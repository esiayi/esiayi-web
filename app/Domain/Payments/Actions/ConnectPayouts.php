<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\IdempotencyKey;
use Stripe\Account;

/** Stripe Connect for detailers: Stripe collects their identity and bank details on its own pages. */
final class ConnectPayouts
{
    public function __construct(private StripeGateway $stripe) {}

    /** The Stripe page to send the owner to, creating their connected account the first time. */
    public function onboardingUrl(DetailerBusiness $business, string $returnUrl, string $refreshUrl): string
    {
        if ($business->stripe_account_id === null) {
            $owner = $business->owners()->first();
            $account = $this->stripe->createAccount([
                'country' => 'GB',
                'email' => $owner?->email,
                'controller' => [
                    'stripe_dashboard' => ['type' => 'express'],
                    'fees' => ['payer' => 'application'],
                    'losses' => ['payments' => 'application'],
                    'requirement_collection' => 'stripe',
                ],
                'capabilities' => ['transfers' => ['requested' => true]],
                'business_profile' => ['name' => $business->name, 'mcc' => '7542', 'product_description' => 'Car detailing booked through ESIAYI'],
                'metadata' => ['business_id' => $business->id],
            ], IdempotencyKey::for($business, 'connect'));

            $business->update(['stripe_account_id' => $account->id]);
        }

        return $this->stripe->createAccountLink([
            'account' => $business->stripe_account_id,
            'type' => 'account_onboarding',
            'return_url' => $returnUrl,
            'refresh_url' => $refreshUrl,
        ])->url;
    }

    /** Payouts are on once Stripe has everything it needs and can send them money. */
    public function sync(DetailerBusiness $business, ?Account $account = null): void
    {
        if ($business->stripe_account_id === null) {
            return;
        }

        $account ??= $this->stripe->retrieveAccount($business->stripe_account_id);

        $business->update([
            'payouts_enabled' => (bool) $account->payouts_enabled
                && (bool) $account->details_submitted
                && ($account->capabilities?->transfers ?? null) === 'active',
        ]);
    }

    public function dashboardUrl(DetailerBusiness $business): string
    {
        return $this->stripe->createLoginLink($business->stripe_account_id)->url;
    }
}
