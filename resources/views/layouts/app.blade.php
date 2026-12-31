<!DOCTYPE html>
<html lang="en-GB" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ isset($title) ? $title.' · ESIAYI' : 'ESIAYI · Book a trusted car detailer near you' }}</title>
    <meta name="description" content="{{ $description ?? 'Vetted, insured car detailers who come to you or work from their own unit. See real prices for your car and book a free time in minutes.' }}">
    <meta name="theme-color" content="#ffffff">
    <meta property="og:site_name" content="ESIAYI">
    <meta property="og:title" content="{{ $title ?? 'Book a trusted car detailer near you' }}">
    <meta property="og:description" content="{{ $description ?? 'Vetted, insured car detailers near you. Real prices, real free times.' }}">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    {{ $head ?? '' }}
</head>
<body class="flex min-h-full flex-col bg-white font-sans text-ink antialiased">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    @php $dark = $darkHeader ?? false; @endphp
    <header x-data="{ scrolled: false }" x-init="scrolled = window.scrollY > 24" x-on:scroll.window.throttle.50ms="scrolled = window.scrollY > 24"
            class="sticky top-0 z-40 border-b transition-colors duration-300 {{ $dark ? '' : 'border-zinc-200 bg-white text-ink' }}"
            @if ($dark) :class="scrolled ? 'border-zinc-200 bg-white text-ink' : 'border-transparent bg-transparent text-white'" @endif>
        <div class="container-page flex h-[72px] items-center justify-between gap-6">
            <a href="{{ route('home') }}" class="display text-[30px] leading-none tracking-normal">ESIAYI</a>

            @if (($headerSearch ?? true) && ! $dark)
                <div class="hidden max-w-md flex-1 md:block">
                    <x-search-form :categories="App\Domain\Catalogue\Models\ServiceCategory::active()->orderBy('sort')->get()" :postcode="session('search.postcode', '')" size="sm" />
                </div>
            @endif

            <nav class="flex items-center gap-1" aria-label="Account">
                @guest
                    <a href="{{ url('/partner/register') }}" class="nav-link hidden sm:inline-flex">List your business</a>
                    <a href="{{ route('login') }}" class="nav-link">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm ml-1">Sign up</a>
                @else
                    <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false">
                        <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="menu"
                                class="flex h-10 items-center gap-2 rounded-full border border-current/25 pr-1 pl-3 transition hover:border-current/60">
                            <x-heroicon-m-bars-3 class="size-5" aria-hidden="true" />
                            <span class="flex size-8 items-center justify-center rounded-full bg-brand text-xs font-bold text-night">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="sr-only">Account menu</span>
                        </button>
                        <div x-cloak x-show="open" x-on:click.outside="open = false" x-transition.opacity.duration.150ms role="menu"
                             class="absolute right-0 mt-2 w-60 overflow-hidden rounded-xl border border-zinc-200 bg-white py-2 text-ink shadow-[0_8px_28px_rgba(0,0,0,0.14)]">
                            <p class="px-4 pt-1 pb-2 text-sm text-zinc-500">{{ auth()->user()->name }}</p>
                            <a href="{{ route('home') }}" class="block px-4 py-2.5 text-[15px] hover:bg-zinc-50" role="menuitem">Find a detailer</a>
                            <a href="{{ route('bookings.index') }}" class="block px-4 py-2.5 text-[15px] hover:bg-zinc-50" role="menuitem">Bookings</a>
                            <a href="{{ route('vehicles') }}" class="block px-4 py-2.5 text-[15px] hover:bg-zinc-50" role="menuitem">Your cars</a>
                            @if (config('fleet.enabled'))
                                <a href="{{ route('driver-check') }}" class="block px-4 py-2.5 text-[15px] hover:bg-zinc-50" role="menuitem">Driver check</a>
                            @endif
                            @if (auth()->user()->isDetailer())
                                <a href="{{ url('/partner') }}" class="block px-4 py-2.5 text-[15px] hover:bg-zinc-50" role="menuitem">Detailer portal</a>
                            @endif
                            <div class="my-2 border-t border-zinc-200"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="block w-full px-4 py-2.5 text-left text-[15px] hover:bg-zinc-50" role="menuitem">Sign out</button>
                            </form>
                        </div>
                    </div>
                @endguest
            </nav>
        </div>
    </header>

    @auth
        @unless (auth()->user()->hasVerifiedEmail())
            <div class="border-b border-amber-200 bg-amber-50">
                <div class="container-page flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2.5 text-sm text-amber-900">
                    <p>Confirm your email so we can reach you about your bookings. We sent a link to <strong>{{ auth()->user()->email }}</strong>.</p>
                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button class="font-semibold underline underline-offset-2">Send it again</button>
                    </form>
                </div>
            </div>
        @endunless
    @endauth
    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 bg-night text-zinc-400">
        <div class="container-page grid gap-10 py-16 text-sm sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
            <div>
                <a href="{{ route('home') }}" class="display text-3xl text-white">ESIAYI</a>
                <p class="mt-3 max-w-xs">Book vetted, insured car detailers near you. At your door or their unit.</p>
            </div>
            <div>
                <p class="font-semibold text-white">Customers</p>
                <ul class="mt-4 space-y-3">
                    <li><a href="{{ route('home') }}" class="hover:text-white">Find a detailer</a></li>
                    <li><a href="{{ route('home') }}#how-it-works" class="hover:text-white">How it works</a></li>
                    <li><a href="{{ route('home') }}#questions" class="hover:text-white">Questions</a></li>
                </ul>
                @php $areas = array_slice(app(App\Domain\Search\AreaPages::class)->live(), 0, 8, true); @endphp
                @if ($areas)
                    <p class="mt-8 font-semibold text-white">Areas</p>
                    <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3">
                        @foreach ($areas as $code => $area)
                            <li><a href="{{ route('areas.show', strtolower($code)) }}" class="hover:text-white">{{ $code }}{{ $area['borough'] ? ', '.$area['borough'] : '' }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
            <div>
                <p class="font-semibold text-white">Detailers</p>
                <ul class="mt-4 space-y-3">
                    <li><a href="{{ url('/partner/register') }}" class="hover:text-white">List your business</a></li>
                    <li><a href="{{ url('/partner/login') }}" class="hover:text-white">Detailer sign in</a></li>
                </ul>
            </div>
            <div>
                <p class="font-semibold text-white">ESIAYI</p>
                <ul class="mt-4 space-y-3">
                    <li>London, United Kingdom</li>
                    <li><a href="mailto:{{ config('mail.from.address') }}" class="hover:text-white">{{ config('mail.from.address') }}</a></li>
                </ul>
            </div>
        </div>
        <div class="container-page flex flex-col gap-3 border-t border-white/10 py-6 text-xs sm:flex-row sm:items-center sm:justify-between">
            @php $company = config('legal.company_name'); @endphp
            <p>
                © {{ date('Y') }} {{ str_starts_with($company, '[') ? 'ESIAYI' : $company }}
                @unless (str_starts_with(config('legal.company_number'), '['))
                    <span class="block sm:inline">· Registered in England and Wales, company {{ config('legal.company_number') }}{{ str_starts_with(config('legal.registered_office'), '[') ? '' : ', '.config('legal.registered_office') }}</span>
                @endunless
            </p>
            <nav class="flex flex-wrap gap-x-5 gap-y-2" aria-label="Legal">
                <a href="{{ route('legal.terms') }}" class="hover:text-white">Terms</a>
                <a href="{{ route('legal.detailers') }}" class="hover:text-white">Detailer terms</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-white">Privacy</a>
                <a href="{{ route('legal.cookies') }}" class="hover:text-white">Cookies</a>
                <a href="{{ route('legal.hire') }}" class="hover:text-white">Courtesy car hire</a>
                <a href="{{ route('legal.guarantee') }}" class="hover:text-white">ESIAYI Guarantee</a>
            </nav>
        </div>
    </footer>

    <x-toast />
    @livewireScripts
</body>
</html>
