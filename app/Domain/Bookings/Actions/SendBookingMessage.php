<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\BookingMessage;
use App\Domain\Bookings\Notifications\NewBookingMessage;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/** A message about one booking between the customer and the detailer, with ESIAYI able to join in. */
final class SendBookingMessage
{
    public function __invoke(Booking $booking, User $sender, string $role, string $body): BookingMessage
    {
        if (! self::isOpen($booking)) {
            throw new DomainException('Messages for this booking are closed. Contact ESIAYI if you need help.');
        }

        $message = $booking->messages()->create(['sender_id' => $sender->id, 'sender_role' => $role, 'body' => trim($body)]);

        // An email for the first message in a while, not one per message in a back-and-forth.
        $recipients = match ($role) {
            BookingMessage::CUSTOMER => $booking->business->owners,
            default => collect([$booking->customer]),
        };

        foreach ($recipients as $recipient) {
            if (Cache::add("booking-message-mail:{$booking->id}:{$recipient->id}", true, now()->addMinutes(10))) {
                Notification::send($recipient, new NewBookingMessage($message));
            }
        }

        return $message;
    }

    /** Open from booking to the end of the problem window, so details and follow-ups can be sorted out here. */
    public static function isOpen(Booking $booking): bool
    {
        return match ($booking->status) {
            BookingStatus::Confirmed, BookingStatus::InProgress => true,
            BookingStatus::Completed => $booking->completed_at?->addHours(config('bookings.problem_window_hours'))->isFuture() ?? false,
            default => false,
        };
    }
}
