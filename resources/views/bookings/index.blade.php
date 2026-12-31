@php use App\Support\Format; @endphp
<x-layouts::app title="Your bookings">
    <div class="container-page max-w-3xl py-10">
        <h1 class="text-3xl font-semibold tracking-tight">Bookings</h1>

        @if ($upcoming->isEmpty() && $past->isEmpty())
            <div class="py-16 text-center">
                <x-heroicon-o-calendar-days class="mx-auto size-10 text-zinc-400" aria-hidden="true" />
                <p class="mt-4 text-lg font-semibold">No bookings yet</p>
                <p class="mt-1 text-zinc-600">When you book a detailer, it shows up here.</p>
                <a href="{{ route('home') }}" class="btn btn-primary mt-6">Find a detailer</a>
            </div>
        @endif

        @foreach (['Coming up' => $upcoming, 'Past' => $past] as $heading => $list)
            @if ($list->isNotEmpty())
                <h2 class="mt-10 text-lg font-semibold">{{ $heading }}</h2>
                <ul class="mt-4 divide-y divide-zinc-200 border-y border-zinc-200">
                    @foreach ($list as $booking)
                        @php $local = Format::local($booking->starts_at); @endphp
                        <li class="flex items-center gap-2">
                            <a href="{{ route('bookings.show', $booking) }}" class="flex min-w-0 flex-1 items-center gap-4 py-4 transition hover:bg-zinc-50 sm:-mx-3 sm:px-3">
                                <span class="flex w-14 shrink-0 flex-col items-center rounded-xl border border-zinc-200 py-1.5">
                                    <span class="text-[11px] font-semibold text-red-600 uppercase">{{ $local->format('M') }}</span>
                                    <span class="text-xl leading-none font-semibold">{{ $local->format('j') }}</span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate font-semibold">{{ $booking->business->name }}</span>
                                    <span class="block text-sm text-zinc-600">{{ $local->format('D, H:i') }} · {{ $booking->vehicle_registration }}</span>
                                </span>
                                <span class="badge shrink-0">{{ $booking->status->customerLabel() }}</span>
                            </a>
                            @if ($heading === 'Past' && $booking->service_id && in_array($booking->status, [App\Domain\Bookings\Enums\BookingStatus::Completed, App\Domain\Bookings\Enums\BookingStatus::PaidOut], true))
                                <a href="{{ $booking->rebookUrl() }}" class="btn btn-secondary btn-sm shrink-0">Book again</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    </div>
</x-layouts::app>
