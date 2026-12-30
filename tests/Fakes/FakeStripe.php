<?php

namespace Tests\Fakes;

use App\Domain\Payments\Stripe\StripeGateway;
use Illuminate\Support\Str;
use Stripe\Account;
use Stripe\AccountLink;
use Stripe\Customer;
use Stripe\Event;
use Stripe\Exception\CardException;
use Stripe\Exception\SignatureVerificationException;
use Stripe\LoginLink;
use Stripe\PaymentIntent;
use Stripe\Refund;
use Stripe\StripeObject;
use Stripe\Transfer;
use Stripe\TransferReversal;

/** Stands in for Stripe in tests. Honours idempotency keys and records every call. */
class FakeStripe implements StripeGateway
{
    /** @var list<array{method: string, params: array, key: ?string}> */
    public array $calls = [];

    /** @var array<string, PaymentIntent> */
    public array $paymentIntents = [];

    /** @var array<string, Account> */
    public array $accounts = [];

    /** @var array<string, list<StripeObject>> */
    public array $listed = ['charges' => [], 'refunds' => [], 'transfers' => []];

    /** @var array<string, StripeObject> */
    private array $byIdempotencyKey = [];

    public function isConfigured(): bool
    {
        return true;
    }

    public function publishableKey(): ?string
    {
        return 'pk_test_fake';
    }

    public function createPaymentIntent(array $params, string $idempotencyKey): PaymentIntent
    {
        if (($params['off_session'] ?? false) && $this->declineOffSession) {
            throw CardException::factory('Your card was declined. This transaction requires authentication.', 402, null, null, null, 'authentication_required');
        }

        return $this->once('createPaymentIntent', $params, $idempotencyKey, function () use ($params) {
            $id = 'pi_'.Str::random(12);
            $status = match (true) {
                ! ($params['confirm'] ?? false) => 'requires_payment_method',
                ($params['capture_method'] ?? null) === 'manual' => 'requires_capture',
                default => 'succeeded',
            };

            $charge = $status === 'requires_payment_method' ? null : $this->recordCharge($params['amount'], captured: $status === 'succeeded');

            return $this->paymentIntents[$id] = PaymentIntent::constructFrom([
                'id' => $id, 'object' => 'payment_intent', 'status' => $status, 'client_secret' => $id.'_secret_x',
                'latest_charge' => $charge, ...$params,
            ]);
        });
    }

    /** Marks a payment intent as paid, the way Stripe would after the customer confirms. */
    public function succeed(string $paymentIntentId): PaymentIntent
    {
        $pi = $this->paymentIntents[$paymentIntentId];

        return $this->paymentIntents[$paymentIntentId] = PaymentIntent::constructFrom([
            ...$pi->toArray(), 'status' => 'succeeded', 'latest_charge' => $this->recordCharge($pi->amount, captured: true), 'payment_method' => 'pm_'.Str::random(12),
        ]);
    }

    public function retrievePaymentIntent(string $id): PaymentIntent
    {
        $this->calls[] = ['method' => 'retrievePaymentIntent', 'params' => ['id' => $id], 'key' => null];

        return $this->paymentIntents[$id];
    }

    /** When set, the next off-session payment is declined, as when a bank asks for 3-D Secure. */
    public bool $declineOffSession = false;

    public function capturePaymentIntent(string $id, int $amount, string $idempotencyKey): PaymentIntent
    {
        return $this->once('capturePaymentIntent', ['id' => $id, 'amount_to_capture' => $amount], $idempotencyKey, function () use ($id, $amount) {
            $charge = $this->paymentIntents[$id]->latest_charge;
            $this->listed['charges'][$charge] = StripeObject::constructFrom([...$this->listed['charges'][$charge]->toArray(), 'captured' => true, 'amount_captured' => $amount]);

            return $this->paymentIntents[$id] = PaymentIntent::constructFrom([...$this->paymentIntents[$id]->toArray(), 'status' => 'succeeded', 'amount_received' => $amount]);
        });
    }

    public function cancelPaymentIntent(string $id): PaymentIntent
    {
        $this->calls[] = ['method' => 'cancelPaymentIntent', 'params' => ['id' => $id], 'key' => null];

        return $this->paymentIntents[$id] = PaymentIntent::constructFrom([...$this->paymentIntents[$id]->toArray(), 'status' => 'canceled']);
    }

    public function createCustomer(array $params, string $idempotencyKey): Customer
    {
        return $this->once('createCustomer', $params, $idempotencyKey, fn () => Customer::constructFrom(['id' => 'cus_'.Str::random(12), 'object' => 'customer', ...$params]));
    }

    public function createRefund(array $params, string $idempotencyKey): Refund
    {
        return $this->once('createRefund', $params, $idempotencyKey, function () use ($params) {
            $refund = Refund::constructFrom(['id' => 're_'.Str::random(12), 'object' => 'refund', 'status' => 'succeeded', 'created' => now()->getTimestamp(), ...$params]);
            $this->listed['refunds'][$refund->id] = $refund;

            return $refund;
        });
    }

    public function createTransfer(array $params, string $idempotencyKey): Transfer
    {
        return $this->once('createTransfer', $params, $idempotencyKey, function () use ($params) {
            $transfer = Transfer::constructFrom(['id' => 'tr_'.Str::random(12), 'object' => 'transfer', 'created' => now()->getTimestamp(), ...$params]);
            $this->listed['transfers'][$transfer->id] = $transfer;

            return $transfer;
        });
    }

    public function createTransferReversal(string $transferId, array $params, string $idempotencyKey): TransferReversal
    {
        return $this->once('createTransferReversal', ['transfer' => $transferId, ...$params], $idempotencyKey, fn () => TransferReversal::constructFrom([
            'id' => 'trr_'.Str::random(12), 'object' => 'transfer_reversal', 'transfer' => $transferId, ...$params,
        ]));
    }

    public function createAccount(array $params, string $idempotencyKey): Account
    {
        return $this->once('createAccount', $params, $idempotencyKey, function () {
            $id = 'acct_'.Str::random(12);

            return $this->accounts[$id] = Account::constructFrom([
                'id' => $id, 'object' => 'account', 'charges_enabled' => false, 'payouts_enabled' => false, 'details_submitted' => false,
            ]);
        });
    }

    /** Marks a connected account as fully onboarded. */
    public function onboard(string $accountId): Account
    {
        return $this->accounts[$accountId] = Account::constructFrom([
            'id' => $accountId, 'object' => 'account', 'charges_enabled' => false, 'payouts_enabled' => true, 'details_submitted' => true,
            'capabilities' => ['transfers' => 'active'],
        ]);
    }

    public function retrieveAccount(string $id): Account
    {
        $this->calls[] = ['method' => 'retrieveAccount', 'params' => ['id' => $id], 'key' => null];

        return $this->accounts[$id];
    }

    public function createAccountLink(array $params): AccountLink
    {
        $this->calls[] = ['method' => 'createAccountLink', 'params' => $params, 'key' => null];

        return AccountLink::constructFrom(['object' => 'account_link', 'url' => 'https://connect.stripe.test/setup/'.$params['account']]);
    }

    public function createLoginLink(string $accountId): LoginLink
    {
        return LoginLink::constructFrom(['object' => 'login_link', 'url' => 'https://connect.stripe.test/express/'.$accountId]);
    }

    public function constructEvent(string $payload, string $signature): Event
    {
        if ($signature !== 'valid') {
            throw SignatureVerificationException::factory('No signatures found matching the expected signature for payload');
        }

        return Event::constructFrom(json_decode($payload, true));
    }

    public function listCreated(string $type, int $from, int $until): iterable
    {
        return array_values(array_filter($this->listed[$type], fn ($o) => ! isset($o->created) || ($o->created >= $from && $o->created < $until)));
    }

    /** A charge as Stripe would list it. An authorised deposit is a charge that isn't captured yet. */
    private function recordCharge(int $amount, bool $captured): string
    {
        $id = 'ch_'.Str::random(12);
        $this->listed['charges'][$id] = StripeObject::constructFrom([
            'id' => $id, 'object' => 'charge', 'amount' => $amount, 'amount_captured' => $captured ? $amount : 0,
            'captured' => $captured, 'status' => 'succeeded', 'created' => now()->getTimestamp(),
        ]);

        return $id;
    }

    /** @return list<array{method: string, params: array, key: ?string}> */
    public function callsTo(string $method): array
    {
        return array_values(array_filter($this->calls, fn ($c) => $c['method'] === $method));
    }

    private function once(string $method, array $params, string $key, \Closure $make): StripeObject
    {
        $this->calls[] = ['method' => $method, 'params' => $params, 'key' => $key];

        return $this->byIdempotencyKey[$method.$key] ??= $make();
    }
}
