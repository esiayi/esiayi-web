<?php

namespace App\Domain\Payments\Stripe;

use Stripe\Account;
use Stripe\AccountLink;
use Stripe\Customer;
use Stripe\Event;
use Stripe\LoginLink;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\StripeObject;
use Stripe\Transfer;
use Stripe\TransferReversal;

/** The Stripe calls the app makes, behind one seam so tests can stand in for Stripe. */
interface StripeGateway
{
    public function isConfigured(): bool;

    public function publishableKey(): ?string;

    public function createPaymentIntent(array $params, string $idempotencyKey): PaymentIntent;

    public function retrievePaymentIntent(string $id): PaymentIntent;

    public function capturePaymentIntent(string $id, int $amount, string $idempotencyKey): PaymentIntent;

    /** Releases an uncaptured hold. */
    public function cancelPaymentIntent(string $id): PaymentIntent;

    public function createCustomer(array $params, string $idempotencyKey): Customer;

    public function createRefund(array $params, string $idempotencyKey): Refund;

    public function createTransfer(array $params, string $idempotencyKey): Transfer;

    public function createTransferReversal(string $transferId, array $params, string $idempotencyKey): TransferReversal;

    public function createAccount(array $params, string $idempotencyKey): Account;

    public function retrieveAccount(string $id): Account;

    public function createAccountLink(array $params): AccountLink;

    public function createLoginLink(string $accountId): LoginLink;

    /** Verifies the signature and parses the event. Throws when it doesn't match. */
    public function constructEvent(string $payload, string $signature): Event;

    /**
     * Charges, refunds or transfers created in a time range, for reconciliation.
     *
     * @param  'charges'|'refunds'|'transfers'  $type
     * @return iterable<StripeObject>
     */
    public function listCreated(string $type, int $from, int $until): iterable;
}
