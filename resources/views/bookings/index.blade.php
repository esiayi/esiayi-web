@php use App\Support\Format; @endphp
<x-layouts::app title="Your bookings">
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Your bookings</h1>

        @if ($upcoming->isEmpty() && $past->isEmpty())
            <p class="mt-4 text-zinc-600">Nothing booked yet. <a href="{{ route('home') }}" class="link">Find a detailer</a></p>
        @endif

        @foreach (['Coming up' => $upcoming, 'Past' => $past] as $heading => $list)
            @if ($list->isNotEmpty())
                <h2 class="mt-8 text-sm font-semibold uppercase tracking-wide text-zinc-500">{{ $heading }}</h2>
                <ul class="mt-3 space-y-3">
                    @foreach ($list as $booking)
                        <li>
                            <a href="{{ route('bookings.show', $booking) }}" class="card flex items-center justify-between gap-4 p-4 hover:shadow-md">
                                <div>
                                    <p class="font-medium">{{ Format::when($booking->starts_at) }}</p>
                                    <p class="text-sm text-zinc-600">{{ $booking->business->name }} · {{ $booking->vehicle_registration }}</p>
                                </div>
                                <span class="text-sm text-zinc-600">{{ $booking->status->customerLabel() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    </div>
</x-layouts::app>
