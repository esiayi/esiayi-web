<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\BookingItemKind;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Bookings\Notifications\SizeDifferenceToPay;
use App\Domain\Bookings\Support\Quote;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** The detailer finds the car is bigger than booked: the customer is asked to pay the difference before the job starts. */
final class RequestSizeTopUp
{
    public function __invoke(Booking $booking, SizeClass $actual, User $actor): SizeTopUp
    {
        $topUp = DB::transaction(function () use ($booking, $actual, $actor) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->with(['items', 'service', 'topUps'])->first();

            if ($booking->status !== BookingStatus::Confirmed) {
                throw new DomainException('The size can only be changed before the job starts.');
            }

            if ($booking->pendingTopUp()) {
                throw new DomainException('The customer already has a size difference to pay.');
            }

            $difference = self::difference($booking, $actual);

            if ($difference <= 0) {
                throw new DomainException("A {$actual->label()} car costs the same or less, so there's nothing to pay. Start the job as normal.");
            }

            $fee = (int) round($difference * ($booking->fee_percent ?? config('payments.fee_percent')) / 100);

            return $booking->topUps()->create([
                'from_size' => $booking->size_class,
                'to_size' => $actual,
                'amount_pence' => $difference,
                'fee_pence' => $fee,
                'detailer_share_pence' => $difference - $fee,
                'status' => TopUpStatus::Pending,
                'requested_by' => $actor->id,
            ]);
        });

        $topUp->booking->customer->notify(new SizeDifferenceToPay($topUp));

        return $topUp;
    }

    /** The job at the real size less what was paid at the booked size, from the detailer's prices today. */
    public static function difference(Booking $booking, SizeClass $actual): int
    {
        if ($booking->service === null) {
            throw new DomainException('This service has been removed, so the new price can\'t be worked out.');
        }

        $detailing = $booking->items->whereIn('kind', [BookingItemKind::Service, BookingItemKind::AddOn]);

        try {
            $quote = Quote::make($booking->service, $actual, $detailing->pluck('add_on_id')->filter()->values()->all());
        } catch (BookingNotAllowed) {
            throw new DomainException("{$booking->service->name} isn't priced for {$actual->label()} cars.");
        }

        return $quote->totalPence() - $detailing->sum('price_pence');
    }
}
