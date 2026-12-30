<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Exceptions\SlotTaken;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\Rental;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/*
 * Real processes pressing "book" at the same instant, each with its own database connection.
 * This is what the Postgres exclusion constraints are for; the feature tests can only simulate it.
 */
uses(TestCase::class, DatabaseTruncation::class);

/**
 * Forks one process per customer, releases them together, and returns what each got.
 *
 * @param  list<User>  $customers
 * @return array<string, int> outcome => count
 */
function pressBookTogether(array $customers, Closure $book): array
{
    $dir = sys_get_temp_dir().'/esiayi-race-'.uniqid();
    mkdir($dir);
    DB::disconnect();
    $pids = [];

    foreach ($customers as $i => $customer) {
        $pid = pcntl_fork();
        if ($pid === 0) {
            DB::purge();
            while (! file_exists("{$dir}/go")) {
                usleep(200);
            }
            try {
                $book($customer);
                $result = 'booked';
            } catch (SlotTaken) {
                $result = 'slot_taken';
            } catch (BookingNotAllowed $e) {
                $result = 'refused';
            } catch (Throwable $e) {
                $result = 'error: '.$e->getMessage();
            }
            file_put_contents("{$dir}/{$i}", $result);
            // Leave without running PHPUnit's shutdown in the child.
            posix_kill(posix_getpid(), SIGKILL);
        }
        $pids[] = $pid;
    }

    touch("{$dir}/go");
    foreach ($pids as $pid) {
        pcntl_waitpid($pid, $status);
    }

    $results = collect(range(0, count($customers) - 1))->map(fn ($i) => file_get_contents("{$dir}/{$i}"))->countBy()->sortKeys()->all();
    array_map('unlink', glob("{$dir}/*"));
    rmdir($dir);
    DB::reconnect();

    return $results;
}

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-01 08:00', 'Europe/London'));
    config(['fleet.enabled' => true]);
});

it('lets exactly one of eight people book the last slot on a single van', function () {
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    $service = $business->services()->sole();
    $customers = collect(range(1, 8))->map(function ($n) {
        $customer = User::factory()->customer()->create();
        carFor($customer, 'small', "RACE{$n}");

        return $customer;
    })->all();
    $start = CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London');

    $results = pressBookTogether($customers, fn (User $c) => app(HoldSlot::class)($c, $service, $c->vehicles()->first(), ServiceMode::Unit, $start));

    expect($results)->toBe(['booked' => 1, 'slot_taken' => 7])
        ->and(Booking::where('status', BookingStatus::PendingPayment)->count())->toBe(1);
});

it('fills both bays and no more when eight people race for two', function () {
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    addStation($business, 'bay', 'Bay B');
    $service = $business->services()->sole();
    $customers = collect(range(1, 8))->map(fn ($n) => tap(User::factory()->customer()->create(), fn ($c) => carFor($c, 'small', "BAY{$n}")))->all();
    $start = CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London');

    $results = pressBookTogether($customers, fn (User $c) => app(HoldSlot::class)($c, $service, $c->vehicles()->first(), ServiceMode::Unit, $start));

    expect($results)->toBe(['booked' => 2, 'slot_taken' => 6])
        ->and(Booking::where('status', BookingStatus::PendingPayment)->distinct()->count('station_id'))->toBe(2);
});

it('gives the one courtesy car to exactly one of six customers booking at once', function () {
    fleetCar();
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    foreach (range(2, 6) as $n) {
        addStation($business, 'bay', "Bay {$n}");
    }
    $service = $business->services()->sole();
    $customers = collect(range(1, 6))->map(fn ($n) => tap(User::factory()->customer()->create(), function ($c) use ($n) {
        carFor($c, 'small', "CAR{$n}");
        approvedDriver($c);
    }))->all();
    $start = CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London');

    $results = pressBookTogether($customers, fn (User $c) => app(HoldSlot::class)($c, $service, $c->vehicles()->first(), ServiceMode::Unit, $start, courtesyCar: true));

    expect($results)->toBe(['booked' => 1, 'refused' => 5])
        ->and(Rental::where('status', RentalStatus::Reserved)->count())->toBe(1)
        ->and(Booking::count())->toBe(1);
});
