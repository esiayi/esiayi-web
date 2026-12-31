<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\DetailerOnTheWay;
use App\Domain\Bookings\Notifications\JobCompleted;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/** What the detailer does on the day: on the way, started with before photos, done with after photos. */
final class JobProgress
{
    /** A job can't be started more than this long before its slot, so payouts can't be pulled forward. */
    private const EARLIEST_START_MINUTES = 60;

    public function onTheWay(Booking $booking, User $actor): void
    {
        $booking->loadMissing('customer');

        if ($booking->status !== BookingStatus::Confirmed || $booking->mode !== ServiceMode::Mobile || $booking->on_the_way_at) {
            throw new DomainException('Only a confirmed mobile job can be marked on the way, once.');
        }

        $booking->update(['on_the_way_at' => now()]);
        $booking->customer->notify(new DetailerOnTheWay($booking));
    }

    /** @param list<string> $photoPaths */
    public function start(Booking $booking, User $actor, array $photoPaths): void
    {
        if ($booking->starts_at->subMinutes(self::EARLIEST_START_MINUTES)->isFuture()) {
            throw new DomainException('You can start a job from an hour before its time.');
        }

        if ($booking->topUps()->where('status', TopUpStatus::Pending)->exists()) {
            throw new DomainException('The customer hasn\'t paid the size difference yet. Wait for them to pay, or do the job at the booked price.');
        }

        DB::transaction(function () use ($booking, $actor, $photoPaths) {
            $booking->moveTo(BookingStatus::InProgress, $actor);
            $booking->update(['started_at' => now()]);
            $this->attachPhotos($booking, 'before', $photoPaths, $actor);
        });
    }

    /** @param list<string> $photoPaths */
    public function complete(Booking $booking, User $actor, array $photoPaths, ?string $notes = null): void
    {
        $booking->loadMissing('customer');

        DB::transaction(function () use ($booking, $actor, $photoPaths, $notes) {
            $booking->moveTo(BookingStatus::Completed, $actor);
            $booking->update(['completed_at' => now(), 'detailer_notes' => trim((string) $notes) ?: null]);
            $this->attachPhotos($booking, 'after', $photoPaths, $actor);
        });

        $booking->customer->notify(new JobCompleted($booking));
    }

    private function attachPhotos(Booking $booking, string $stage, array $paths, User $actor): void
    {
        if ($paths === []) {
            throw new DomainException('Add at least one photo.');
        }

        foreach ($paths as $path) {
            $booking->photos()->create(['stage' => $stage, 'path' => $path, 'uploaded_by' => $actor->id]);
        }
    }
}
