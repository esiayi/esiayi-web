@php use App\Support\Format; use App\Domain\Accounts\Enums\ServiceMode; @endphp
<x-layouts::app :title="'Booking '.$booking->reference">
    <div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
        <p class="text-sm text-zinc-500">Booking {{ $booking->reference }}</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ Format::when($booking->starts_at) }}</h1>
        <p class="mt-1 text-zinc-600">{{ $booking->business->name }}</p>

        @if ($booking->isHeld())
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-medium">We're holding this time until {{ Format::local($booking->hold_expires_at)->format('H:i') }}.</p>
                <p class="mt-1">Online payment is being switched on. Until then, held times are let go automatically.</p>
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
                        @else
                            {{ $booking->business->unit_address }}, {{ $booking->business->base_postcode }}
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
