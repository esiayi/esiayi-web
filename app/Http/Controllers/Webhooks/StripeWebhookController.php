<?php

namespace App\Http\Controllers\Webhooks;

use App\Domain\Payments\Jobs\HandleStripeEvent;
use App\Domain\Payments\Models\StripeEvent;
use App\Domain\Payments\Stripe\StripeGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Stripe\Exception\SignatureVerificationException;
use UnexpectedValueException;

/** Checks the signature, stores each event once, and leaves the work to the queue. */
class StripeWebhookController
{
    public function __invoke(Request $request, StripeGateway $stripe): Response
    {
        try {
            $event = $stripe->constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'));
        } catch (SignatureVerificationException|UnexpectedValueException) {
            return response('Invalid signature', 400);
        }

        $fresh = StripeEvent::query()->insertOrIgnore([
            'id' => $event->id,
            'type' => $event->type,
            'payload' => json_encode($event->toArray()),
            'created_at' => now(),
        ]);

        if ($fresh) {
            HandleStripeEvent::dispatch($event->id);
        }

        return response()->noContent();
    }
}
