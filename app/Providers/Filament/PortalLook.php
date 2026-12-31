<?php

namespace App\Providers\Filament;

use App\Filament\Support\InitialsAvatars;
use Filament\Enums\GlobalSearchPosition;
use Filament\Enums\ThemeMode;
use Filament\Enums\UserMenuPosition;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\HtmlString;

/**
 * The look both portals share: a full-height sidebar holding the logo, search and account menu,
 * and page changes that swap only the content instead of reloading the whole page.
 */
class PortalLook
{
    public static function apply(Panel $panel, string $label): Panel
    {
        return $panel
            ->brandName('ESIAYI '.$label)
            ->brandLogo(fn () => view('filament.brand', ['label' => $label]))
            ->brandLogoHeight('2rem')
            ->favicon(asset('favicon.svg'))
            ->defaultAvatarProvider(InitialsAvatars::class)
            ->colors([
                'primary' => Color::hex('#0a84d6'),
                'gray' => Color::Zinc,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
                'info' => Color::Sky,
            ])
            ->font('Inter')
            ->viteTheme('resources/css/filament/theme.css')
            ->defaultThemeMode(ThemeMode::Light)
            ->topbar(false)
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->globalSearch(position: GlobalSearchPosition::Sidebar)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->sidebarWidth('16.5rem')
            ->maxContentWidth(Width::SevenExtraLarge)
            // Swap only the page content on navigation, and fetch a page when its link is hovered.
            // Files and the public site load normally.
            ->spa(hasPrefetching: true)
            ->spaUrlExceptions(fn (): array => [
                url('/storage/*'),
                url('/legal/*'),
                url('/d/*'),
                url('/calendar/*'),
            ])
            ->unsavedChangesAlerts()
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('<meta name="theme-color" content="#07090c">'),
            );
    }
}
