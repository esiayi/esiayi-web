<!DOCTYPE html>
<html lang="en-GB" class="h-full bg-zinc-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ESIAYI' : 'ESIAYI · Car detailing near you' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-full flex-col font-sans text-zinc-900 antialiased">
    <header class="border-b border-zinc-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('home') }}" class="text-lg font-bold tracking-tight">ESIAYI</a>
            <nav class="flex items-center gap-1 text-sm font-medium sm:gap-2">
                @auth
                    <a href="{{ route('bookings.index') }}" class="rounded-lg px-3 py-2 hover:bg-zinc-100">Bookings</a>
                    <a href="{{ route('vehicles') }}" class="rounded-lg px-3 py-2 hover:bg-zinc-100">Cars</a>
                    @if (auth()->user()->isDetailer())
                        <a href="{{ url('/partner') }}" class="hidden rounded-lg px-3 py-2 hover:bg-zinc-100 sm:block">Detailer portal</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="rounded-lg px-3 py-2 hover:bg-zinc-100">Sign out</button>
                    </form>
                @else
                    <a href="{{ url('/partner/register') }}" class="hidden rounded-lg px-3 py-2 text-zinc-600 hover:bg-zinc-100 sm:block">For detailers</a>
                    <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 hover:bg-zinc-100">Sign in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Sign up</a>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('status'))
        <div class="border-b border-emerald-200 bg-emerald-50">
            <p class="mx-auto max-w-6xl px-4 py-3 text-sm text-emerald-900 sm:px-6">{{ session('status') }}</p>
        </div>
    @endif

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-2 px-4 py-6 text-sm text-zinc-500 sm:flex-row sm:justify-between sm:px-6">
            <p>ESIAYI Ltd, London</p>
            <a href="{{ url('/partner/register') }}" class="hover:text-zinc-900">List your detailing business</a>
        </div>
    </footer>
    @livewireScripts
</body>
</html>
