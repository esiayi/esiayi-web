<?php

namespace App\Providers;

use App\Domain\Payments\Stripe\StripeClientGateway;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Http\Responses\CustomerLoginResponse;
use App\Http\Responses\PanelLoginResponse;
use App\Support\Sms\LogSmsSender;
use App\Support\Sms\NullSmsSender;
use App\Support\Sms\SmsChannel;
use App\Support\Sms\SmsSender;
use App\Support\Sms\TwilioSmsSender;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StripeGateway::class, StripeClientGateway::class);

        // In test and sandbox modes Stripe adds advice to responses, which stripe-php raises as a PHP warning and
        // Laravel turns into an exception, after the API call has already succeeded. Never let advice fail a request.
        if (getenv('STRIPE_SUPPRESS_NOTICES') === false) {
            putenv('STRIPE_SUPPRESS_NOTICES=true');
        }
        $this->app->bind(\Filament\Auth\Http\Responses\Contracts\LoginResponse::class, PanelLoginResponse::class);
        $this->app->bind(LoginResponse::class, CustomerLoginResponse::class);

        $this->app->singleton(SmsSender::class, fn () => match (config('sms.driver')) {
            'twilio' => new TwilioSmsSender(
                (string) config('sms.twilio.account_sid'),
                (string) config('sms.twilio.auth_token'),
                (string) config('sms.from'),
                config('sms.twilio.messaging_service_sid') ?: null,
            ),
            'none' => new NullSmsSender,
            default => new LogSmsSender,
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        FilamentTimezone::set(config('app.display_timezone'));

        $this->app->make(ChannelManager::class)->extend('sms', fn ($app) => $app->make(SmsChannel::class));

        // Fail loudly in development on N+1 queries and on fields that mass assignment would drop.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        DB::prohibitDestructiveCommands($this->app->isProduction());
    }
}
