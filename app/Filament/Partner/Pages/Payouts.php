<?php

namespace App\Filament\Partner\Pages;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Payments\Actions\ConnectPayouts;
use App\Domain\Payments\Models\Payout;
use App\Domain\Payments\Stripe\StripeGateway;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class Payouts extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.partner.pages.payouts';

    public function mount(ConnectPayouts $connect, StripeGateway $stripe): void
    {
        $business = $this->business();

        // Back from Stripe's onboarding: check what Stripe now knows instead of waiting for the webhook.
        if (request()->query('stripe') === 'return' && $stripe->isConfigured()) {
            $connect->sync($business);
        }

        // Stripe's link expired before they finished; make a fresh one.
        if (request()->query('stripe') === 'refresh' && $stripe->isConfigured()) {
            $this->redirect($this->onboardingUrl($connect), navigate: false);
        }
    }

    public function business(): DetailerBusiness
    {
        return Filament::getTenant()->refresh();
    }

    /** @return Collection<int, Payout> */
    public function payouts(): Collection
    {
        return Payout::where('detailer_business_id', $this->business()->id)->with('booking')->latest('id')->limit(20)->get();
    }

    public function stripeReady(): bool
    {
        return app(StripeGateway::class)->isConfigured();
    }

    protected function getHeaderActions(): array
    {
        $business = $this->business();

        return [
            Action::make('connect')
                ->label($business->stripe_account_id ? 'Finish setting up with Stripe' : 'Connect with Stripe')
                ->visible(fn () => $this->stripeReady() && ! $business->payouts_enabled)
                ->action(fn (ConnectPayouts $connect) => $this->redirect($this->onboardingUrl($connect))),
            Action::make('dashboard')
                ->label('Open Stripe')
                ->color('gray')
                ->visible(fn () => $this->stripeReady() && $business->payouts_enabled)
                ->action(fn (ConnectPayouts $connect) => $this->redirect($connect->dashboardUrl($business))),
        ];
    }

    private function onboardingUrl(ConnectPayouts $connect): string
    {
        return $connect->onboardingUrl(
            $this->business(),
            returnUrl: static::getUrl(['stripe' => 'return']),
            refreshUrl: static::getUrl(['stripe' => 'refresh']),
        );
    }
}
