<?php

namespace App\Domain\Payments\Stripe;

use Stripe\Account;
use Stripe\AccountLink;
use Stripe\Customer;
use Stripe\Event;
use Stripe\LoginLink;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\StripeClient;
use Stripe\Transfer;
use Stripe\TransferReversal;
use Stripe\Webhook;

final class StripeClientGateway implements StripeGateway
{
    private ?StripeClient $client = null;

    public function isConfigured(): bool
    {
        return filled(config('services.stripe.secret')) && filled(config('services.stripe.key'));
    }

    public function publishableKey(): ?string
    {
        return config('services.stripe.key');
    }

    public function createPaymentIntent(array $params, string $idempotencyKey): PaymentIntent
    {
        return $this->client()->paymentIntents->create($params, ['idempotency_key' => $idempotencyKey]);
    }

    public function retrievePaymentIntent(string $id): PaymentIntent
    {
        return $this->client()->paymentIntents->retrieve($id);
    }

    public function capturePaymentIntent(string $id, int $amount, string $idempotencyKey): PaymentIntent
    {
        return $this->client()->paymentIntents->capture($id, ['amount_to_capture' => $amount], ['idempotency_key' => $idempotencyKey]);
    }

    public function cancelPaymentIntent(string $id): PaymentIntent
    {
        return $this->client()->paymentIntents->cancel($id);
    }

    public function createCustomer(array $params, string $idempotencyKey): Customer
    {
        return $this->client()->customers->create($params, ['idempotency_key' => $idempotencyKey]);
    }

    public function createRefund(array $params, string $idempotencyKey): Refund
    {
        return $this->client()->refunds->create($params, ['idempotency_key' => $idempotencyKey]);
    }

    public function createTransfer(array $params, string $idempotencyKey): Transfer
    {
        return $this->client()->transfers->create($params, ['idempotency_key' => $idempotencyKey]);
    }

    public function createTransferReversal(string $transferId, array $params, string $idempotencyKey): TransferReversal
    {
        return $this->client()->transfers->createReversal($transferId, $params, ['idempotency_key' => $idempotencyKey]);
    }

    public function createAccount(array $params, string $idempotencyKey): Account
    {
        return $this->client()->accounts->create($params, ['idempotency_key' => $idempotencyKey]);
    }

    public function retrieveAccount(string $id): Account
    {
        return $this->client()->accounts->retrieve($id);
    }

    public function createAccountLink(array $params): AccountLink
    {
        return $this->client()->accountLinks->create($params);
    }

    public function createLoginLink(string $accountId): LoginLink
    {
        return $this->client()->accounts->createLoginLink($accountId);
    }

    public function constructEvent(string $payload, string $signature): Event
    {
        return Webhook::constructEvent($payload, $signature, (string) config('services.stripe.webhook_secret'));
    }

    public function listCreated(string $type, int $from, int $until): iterable
    {
        return $this->client()->{$type}->all(['created' => ['gte' => $from, 'lt' => $until], 'limit' => 100])->autoPagingIterator();
    }

    private function client(): StripeClient
    {
        return $this->client ??= new StripeClient((string) config('services.stripe.secret'));
    }
}
