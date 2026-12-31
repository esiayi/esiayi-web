<?php

namespace App\Domain\Fleet\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\Rental;
use App\Domain\Fleet\Notifications\DamageCharged;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\IdempotencyKey;
use App\Domain\Payments\Support\Staff;
use App\Models\User;
use App\Support\Format;
use DomainException;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\ApiErrorException;
use Stripe\PaymentIntent;

/**
 * Handing a courtesy car over and taking it back. Handover holds a deposit on the card the customer paid with;
 * return releases it, or takes part of it for damage, falling back to charging the saved card when the hold has lapsed.
 */
final class CarHandover
{
    public function __construct(private StripeGateway $stripe, private StartPayment $payments) {}

    /** @param array{fuel_eighths: int, mileage: int, photos: list<string>, notes?: ?string} $inspection */
    public function handOver(Rental $rental, User $staff, array $inspection, string $signedName): void
    {
        $rental->loadMissing(['booking.payment', 'car', 'customer']);
        $booking = $rental->booking;

        if ($rental->status !== RentalStatus::Reserved || ! in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::InProgress], true)) {
            throw new DomainException('Only a reserved car on a paid booking can be handed over.');
        }

        $this->requirePhotos($inspection);

        DB::transaction(function () use ($rental, $staff, $inspection, $signedName) {
            $rental->inspections()->create([...$inspection, 'stage' => 'handover', 'damage_found' => false, 'inspected_by' => $staff->id]);
            $rental->update(['agreement_signed_name' => trim($signedName), 'agreement_signed_at' => now(), 'checked_out_at' => now()]);
            $rental->moveTo(RentalStatus::CheckedOut);
            $rental->car->update(['mileage' => $inspection['mileage']]);
        });

        $this->holdDeposit($rental);
    }

    /** @param array{fuel_eighths: int, mileage: int, photos: list<string>, notes?: ?string} $inspection */
    public function takeBack(Rental $rental, User $staff, array $inspection, int $damagePence = 0): void
    {
        $rental->loadMissing(['booking.payment', 'car', 'customer']);

        if ($rental->status !== RentalStatus::CheckedOut) {
            throw new DomainException('Only a car that is out can be taken back.');
        }

        $this->requirePhotos($inspection);

        DB::transaction(function () use ($rental, $staff, $inspection, $damagePence) {
            $rental->inspections()->create([...$inspection, 'stage' => 'return', 'damage_found' => $damagePence > 0, 'inspected_by' => $staff->id]);
            $rental->update(['returned_at' => now()]);
            $rental->moveTo(RentalStatus::Returned);
            $rental->car->update(['mileage' => $inspection['mileage']]);
        });

        if ($damagePence < 1) {
            $this->releaseDeposit($rental);
            $rental->moveTo(RentalStatus::Closed);

            return;
        }

        $this->chargeDamage($rental, $damagePence);
        $rental->moveTo(RentalStatus::DamageClaim);
        $rental->customer->notify(new DamageCharged($rental, $inspection['notes'] ?? null));
    }

    private function holdDeposit(Rental $rental): void
    {
        try {
            $intent = $this->offSessionPayment($rental, $rental->deposit_pence, manualCapture: true, key: IdempotencyKey::for($rental, 'deposit'), description: "Courtesy car deposit, {$rental->booking->reference}");
            $held = $intent->status === PaymentIntent::STATUS_REQUIRES_CAPTURE;
            $rental->update(['deposit_intent_id' => $intent->id, 'deposit_status' => $held ? 'held' : 'failed', 'deposit_held_at' => $held ? now() : null]);
        } catch (ApiErrorException $e) {
            $held = false;
            $rental->update(['deposit_status' => 'failed']);
        }

        if (! $held) {
            Staff::alert("No deposit hold for {$rental->car->registration}", [
                "The card on {$rental->booking->reference} wouldn't take the deposit hold without the customer confirming it.",
                'Take the deposit another way before the car leaves, or keep the keys.',
            ]);
        }
    }

    private function releaseDeposit(Rental $rental): void
    {
        if ($rental->deposit_status === 'held') {
            $this->stripe->cancelPaymentIntent($rental->deposit_intent_id);
            $rental->update(['deposit_status' => 'released']);
        }
    }

    private function chargeDamage(Rental $rental, int $damagePence): void
    {
        $booking = $rental->booking;
        $holdUsable = $rental->deposit_status === 'held'
            && $rental->deposit_held_at?->isAfter(now()->subDays(config('fleet.deposit_hold_days')));

        $fromHold = $holdUsable ? min($damagePence, $rental->deposit_pence) : 0;
        $rest = $damagePence - $fromHold;

        if ($fromHold > 0) {
            $captured = $this->stripe->capturePaymentIntent($rental->deposit_intent_id, $fromHold, IdempotencyKey::for($rental, 'damage-hold'));
            LedgerEntry::record($booking, LedgerType::Charge, $fromHold, (string) $captured->latest_charge);
            $rental->update(['deposit_status' => 'captured']);
        } else {
            $this->releaseDeposit($rental);
        }

        if ($rest > 0) {
            try {
                $charge = $this->offSessionPayment($rental, $rest, manualCapture: false, key: IdempotencyKey::for($rental, 'damage', $rest), description: "Courtesy car damage, {$booking->reference}");
                LedgerEntry::record($booking, LedgerType::Charge, $rest, (string) $charge->latest_charge);
            } catch (ApiErrorException $e) {
                Staff::alert("Damage charge failed for {$rental->car->registration}", [
                    'We couldn\'t charge '.Format::money($rest)." to the card on {$booking->reference}: {$e->getMessage()}",
                    'Contact the customer to collect it.',
                ]);
                $damagePence -= $rest;
            }
        }

        $rental->update(['damage_charged_pence' => $damagePence]);
    }

    private function offSessionPayment(Rental $rental, int $amount, bool $manualCapture, string $key, string $description): PaymentIntent
    {
        $paid = $this->stripe->retrievePaymentIntent($rental->booking->payment->stripe_payment_intent_id);

        return $this->stripe->createPaymentIntent([
            'amount' => $amount,
            'currency' => config('payments.currency'),
            'customer' => $this->payments->customerId($rental->customer),
            'payment_method' => is_string($paid->payment_method) ? $paid->payment_method : $paid->payment_method?->id,
            'off_session' => true,
            'confirm' => true,
            ...($manualCapture ? ['capture_method' => 'manual'] : []),
            'description' => $description,
            'metadata' => ['booking_id' => $rental->booking_id, 'rental_id' => $rental->id],
        ], $key);
    }

    private function requirePhotos(array $inspection): void
    {
        if (count($inspection['photos'] ?? []) < 1) {
            throw new DomainException('Add photos of all four sides and the dashboard.');
        }
    }
}
