<?php

namespace App\Providers\Filament;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Filament\Auth\EditProfile;
use App\Filament\Partner\Pages\Auth\Register;
use App\Filament\Partner\Pages\Dashboard;
use App\Filament\Partner\Pages\Tenancy\EditBusinessProfile;
use App\Filament\Partner\Pages\Tenancy\RegisterDetailerBusiness;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PartnerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PortalLook::apply($panel, 'for detailers')
            ->id('partner')
            ->path('partner')
            ->login()
            ->registration(Register::class)
            ->emailVerification()
            ->passwordReset()
            ->profile(EditProfile::class)
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.partner.bottom-nav'))
            ->tenant(DetailerBusiness::class, slugAttribute: 'slug', ownershipRelationship: 'business')
            ->tenantRegistration(RegisterDetailerBusiness::class)
            ->tenantProfile(EditBusinessProfile::class)
            ->discoverResources(in: app_path('Filament/Partner/Resources'), for: 'App\Filament\Partner\Resources')
            ->discoverPages(in: app_path('Filament/Partner/Pages'), for: 'App\Filament\Partner\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Partner/Widgets'), for: 'App\Filament\Partner\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
