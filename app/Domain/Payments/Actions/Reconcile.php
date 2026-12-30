<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\Staff;
use Carbon\CarbonImmutable;

/**
 * Compares a day of money movements in the ledger with the charges, refunds and transfers Stripe has.
 * Anything on one side only, or with a different amount, goes to ESIAYI staff.
 */
final class Reconcile
{
    private const STRIPE_LISTS = [
        'charges' => LedgerType::Charge,
        'refunds' => LedgerType::Refund,
        'transfers' => LedgerType::Transfer,
    ];

    public function __construct(private StripeGateway $stripe) {}

    /** @return list<string> the problems found */
    public function __invoke(CarbonImmutable $day): array
    {
        $from = $day->utc()->startOfDay();
        $until = $from->addDay();
        $problems = [];

        foreach (self::STRIPE_LISTS as $list => $type) {
            // The ledger writes an entry a moment after Stripe creates the object, so look a day either side.
            $stripe = [];
            foreach ($this->stripe->listCreated($list, $from->subDay()->getTimestamp(), $until->addDay()->getTimestamp()) as $object) {
                if ($list === 'charges' && ($object->status !== 'succeeded' || $object->captured === false)) {
                    continue;
                }
                $amount = $list === 'charges' ? (int) ($object->amount_captured ?? $object->amount) : (int) $object->amount;
                $stripe[$object->id] = ['amount' => $amount, 'created' => (int) $object->created];
            }

            $stripeToday = array_filter($stripe, fn ($o) => $o['created'] >= $from->getTimestamp() && $o['created'] < $until->getTimestamp());
            $ledgerToday = LedgerEntry::where('type', $type)->where('occurred_at', '>=', $from)->where('occurred_at', '<', $until)->pluck('amount_pence', 'stripe_id')->all();
            $ledgerForStripe = LedgerEntry::where('type', $type)->whereIn('stripe_id', array_keys($stripeToday))->pluck('amount_pence', 'stripe_id')->all();

            foreach ($stripeToday as $id => $object) {
                if (! array_key_exists($id, $ledgerForStripe)) {
                    $problems[] = "Stripe has {$type->value} {$id} for {$object['amount']}p that the ledger doesn't.";
                } elseif ($ledgerForStripe[$id] !== $object['amount']) {
                    $problems[] = "{$type->value} {$id} is {$ledgerForStripe[$id]}p in the ledger and {$object['amount']}p in Stripe.";
                }
            }

            foreach ($ledgerToday as $id => $amount) {
                if (! array_key_exists($id, $stripe)) {
                    $problems[] = "The ledger has {$type->value} {$id} for {$amount}p that Stripe doesn't.";
                }
            }
        }

        if ($problems !== []) {
            Staff::alert('Stripe and the ledger disagree for '.$from->toDateString(), $problems);
        }

        return $problems;
    }
}
