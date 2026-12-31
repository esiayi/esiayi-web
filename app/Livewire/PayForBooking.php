<?php

namespace App\Livewire;

use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Stripe\StripeGateway;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Stripe's Payment Element for a held booking. Cards, Apple Pay and Google Pay, with 3-D Secure handled by Stripe. */
class PayForBooking extends Component
{
    #[Locked]
    public int $bookingId;

    #[Locked]
    public ?string $clientSecret = null;

    public ?string $problem = null;

    public function mount(Booking $booking, StartPayment $start, StripeGateway $stripe): void
    {
        abort_unless($booking->customer_id === auth()->id(), 404);
        $this->bookingId = $booking->id;

        if (! $stripe->isConfigured()) {
            $this->problem = "Online payment isn't switched on yet. We'll let this time go when the hold runs out.";

            return;
        }

        try {
            $this->clientSecret = $start($booking)->client_secret;
        } catch (BookingNotAllowed $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function render(StripeGateway $stripe)
    {
        $booking = Booking::with('customer')->findOrFail($this->bookingId);

        return view('livewire.pay-for-booking', [
            'publishableKey' => $stripe->publishableKey(),
            'returnUrl' => route('bookings.return', $booking),
            'withCar' => $booking->rental()->exists(),
            // Stripe guesses the country from the visitor's location, and asks again for details we already have.
            'billingDetails' => ['name' => $booking->customer->name, 'email' => $booking->customer->email, 'address' => ['country' => 'GB']],
        ]);
    }
}
