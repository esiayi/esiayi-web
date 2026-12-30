@php use App\Support\Format; use App\Domain\Accounts\Enums\ServiceMode; @endphp
<x-layouts::app :title="'Booking '.$booking->reference">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <p class="text-sm text-zinc-500">Booking {{ $booking->reference }}</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ Format::when($booking->starts_at) }}</h1>
        <p class="mt-1 text-zinc-600">{{ $booking->business->name }}</p>

        @if ($booking->isHeld())
            <div class="card mt-6 p-5">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 class="font-semibold">Pay {{ Format::money($booking->total_pence) }}</h2>
                    <p class="text-sm text-amber-700">Held until {{ Format::local($booking->hold_expires_at)->format('H:i') }}</p>
                </div>
                <div class="mt-4">
                    <livewire:pay-for-booking :booking="$booking" />
                </div>
            </div>
        @else
            <p class="mt-6 inline-flex rounded-full bg-zinc-100 px-3 py-1 text-sm font-medium">{{ $booking->status->label() }}</p>
        @endif

        <div class="card mt-6 divide-y divide-zinc-100">
            <dl class="grid gap-4 p-5 text-sm sm:grid-cols-2">
                <div><dt class="text-zinc-500">Car</dt><dd class="mt-0.5 font-medium">{{ $booking->vehicle_registration }}{{ $booking->vehicle_description ? ', '.$booking->vehicle_description : '' }}</dd></div>
                <div><dt class="text-zinc-500">Takes about</dt><dd class="mt-0.5 font-medium">{{ Format::duration($booking->duration_min) }}</dd></div>
                <div class="sm:col-span-2">
                    <dt class="text-zinc-500">Where</dt>
                    <dd class="mt-0.5 font-medium">
                        @if ($booking->mode === ServiceMode::Mobile)
                            {{ collect([$booking->address_line_1, $booking->address_line_2, $booking->town, $booking->postcode])->filter()->join(', ') }}
                        @elseif ($booking->status->blocksTime() && ! $booking->isHeld())
                            {{ $booking->business->unit_address }}, {{ $booking->business->base_postcode }}
                        @else
                            Their unit in {{ Str::before($booking->business->base_postcode, ' ') }}. You'll see the address once you've paid.
                        @endif
                    </dd>
                </div>
            </dl>
            <table class="w-full text-sm">
                <tbody>
                    @foreach ($booking->items as $item)
                        <tr><td class="px-5 py-2.5">{{ $item->name }}</td><td class="px-5 py-2.5 text-right">{{ Format::money($item->price_pence) }}</td></tr>
                    @endforeach
                    <tr class="font-semibold"><td class="px-5 py-3">Total</td><td class="px-5 py-3 text-right">{{ Format::money($booking->total_pence) }}</td></tr>
                </tbody>
            </table>
        </div>

        @if ($booking->isHeld())
            <form method="POST" action="{{ route('bookings.release', $booking) }}" class="mt-6">
                @csrf
                <button class="btn btn-secondary">Let this time go</button>
            </form>
        @endif
    </div>
</x-layouts::app>
