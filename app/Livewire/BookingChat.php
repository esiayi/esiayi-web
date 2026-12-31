<?php

namespace App\Livewire;

use App\Domain\Bookings\Actions\SendBookingMessage;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\BookingMessage;
use DomainException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** The message thread on a booking, for the customer, the detailer and ESIAYI staff. */
class BookingChat extends Component
{
    #[Locked]
    public int $bookingId;

    #[Locked]
    public string $as;

    public string $body = '';

    public function mount(Booking $booking, string $as): void
    {
        abort_unless($this->allowed($booking, $as), 403);
        $this->bookingId = $booking->id;
        $this->as = $as;
    }

    public function send(SendBookingMessage $send): void
    {
        $this->validate(['body' => ['required', 'string', 'max:1000']], ['body.required' => 'Write a message first.']);
        $booking = $this->booking();
        abort_unless($this->allowed($booking, $this->as), 403);

        try {
            $send($booking, auth()->user(), $this->as, $this->body);
            $this->reset('body');
        } catch (DomainException $e) {
            $this->addError('body', $e->getMessage());
        }
    }

    public function render()
    {
        $booking = $this->booking();
        $messages = $booking->messages()->with('sender')->get();

        $booking->messages()->whereNull('read_at')->where('sender_role', '!=', $this->as)->update(['read_at' => now()]);

        return view('livewire.booking-chat', [
            'booking' => $booking,
            'messages' => $messages,
            'open' => SendBookingMessage::isOpen($booking),
        ]);
    }

    private function booking(): Booking
    {
        return Booking::with(['business', 'customer'])->findOrFail($this->bookingId);
    }

    private function allowed(Booking $booking, string $as): bool
    {
        $user = auth()->user();

        return match ($as) {
            BookingMessage::CUSTOMER => $booking->customer_id === $user?->id,
            BookingMessage::DETAILER => $user && $booking->business->members()->whereKey($user->id)->exists(),
            BookingMessage::STAFF => $user?->isStaff() ?? false,
            default => false,
        };
    }
}
