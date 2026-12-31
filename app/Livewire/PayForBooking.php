<?php

namespace App\Livewire;

use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\StartTopUpPayment;
use App\Domain\Payments\Stripe\StripeGateway;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Stripe's Payment Element for a held booking. Cards, Apple Pay and Google Pay, with 3-D Secure handled by Stripe. */
class PayForBooking extends Component
{
    #[Locked]
    public int $bookingId;

    #[Locked]
    public ?int $topUpId = null;

    #[Locked]
    public ?string $clientSecret = null;

    public ?string $problem = null;

    public function mount(Booking $booking, StartPayment $start, StartTopUpPayment $startTopUp, StripeGateway $stripe, ?SizeTopUp $topUp = null): void
    {
        abort_unless($booking->customer_id === auth()->id(), 404);
        abort_if($topUp && $topUp->booking_id !== $booking->id, 404);
        $this->bookingId = $booking->id;
        $this->topUpId = $topUp?->id;

        if (! $stripe->isConfigured()) {
            $this->problem = "Online payment isn't switched on yet. We'll let this time go when the hold runs out.";

            return;
        }

        try {
            $this->clientSecret = ($topUp ? $startTopUp($topUp) : $start($booking))->client_secret;
        } catch (BookingNotAllowed $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function render(StripeGateway $stripe)
    {
        $booking = Booking::with('customer')->findOrFail($this->bookingId);

        return view('livewire.pay-for-booking', [
            'publishableKey' => $stripe->publishableKey(),
            'returnUrl' => $this->topUpId ? route('bookings.top-up-return', [$booking, $this->topUpId]) : route('bookings.return', $booking),
            'withCar' => ! $this->topUpId && $booking->rental()->exists(),
            'forTopUp' => $this->topUpId !== null,
            // Stripe guesses the country from the visitor's location, and asks again for details we already have.
            'billingDetails' => ['name' => $booking->customer->name, 'email' => $booking->customer->email, 'address' => ['country' => 'GB']],
        ]);
    }
}
