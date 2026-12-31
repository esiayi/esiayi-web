@php
    use App\Filament\Partner\Pages\Calendar;
    use App\Filament\Partner\Pages\Dashboard;
    use App\Filament\Partner\Pages\Payouts;
    use App\Filament\Partner\Resources\Bookings\BookingResource;
    use Filament\Facades\Filament;

    $tenant = Filament::getTenant();
@endphp
@if ($tenant && auth()->check() && $tenant->readiness()->isComplete())
    @php
        $items = [
            ['Today', Dashboard::getUrl(), 'heroicon-o-sun', 'heroicon-s-sun', request()->routeIs(Dashboard::getRouteName())],
            ['Calendar', Calendar::getUrl(), 'heroicon-o-calendar', 'heroicon-s-calendar', request()->routeIs(Calendar::getRouteName())],
            ['Jobs', BookingResource::getUrl(), 'heroicon-o-calendar-days', 'heroicon-s-calendar-days', request()->routeIs(BookingResource::getRouteBaseName().'.*')],
            ['Money', Payouts::getUrl(), 'heroicon-o-banknotes', 'heroicon-s-banknotes', request()->routeIs(Payouts::getRouteName())],
        ];
    @endphp
    <nav class="esy-bottom-nav lg:hidden" aria-label="Quick links">
        @foreach ($items as [$label, $url, $icon, $activeIcon, $active])
            <a href="{{ $url }}" wire:navigate @class(['esy-bottom-nav-item', 'esy-active' => $active]) @if ($active) aria-current="page" @endif>
                <x-filament::icon :icon="$active ? $activeIcon : $icon" class="size-6" />
                <span>{{ $label }}</span>
            </a>
        @endforeach
        <button type="button" class="esy-bottom-nav-item" x-data x-on:click="$store.sidebar.open()" aria-controls="fi-main-sidebar">
            <x-filament::icon icon="heroicon-o-bars-3" class="size-6" />
            <span>More</span>
        </button>
    </nav>
@endif
