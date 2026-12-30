<?php

namespace App\Domain\Payments\Jobs;

use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\Staff;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class PayDetailers implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(PayDetailer $pay, StripeGateway $stripe): void
    {
        if (! $stripe->isConfigured()) {
            return;
        }

        PayDetailer::due()->with('business.owners')->orderBy('id')->each(function ($booking) use ($pay) {
            try {
                $pay($booking);
            } catch (Throwable $e) {
                report($e);
                Staff::alert("Payout failed for {$booking->reference}", [$e->getMessage(), 'It will be tried again next hour.']);
            }
        });
    }
}
