{{-- Inline styles: Filament's compiled CSS only has the classes Filament itself uses. --}}
@php use App\Support\Format; $business = $this->business(); @endphp
<x-filament-panels::page>
    <x-filament::section :heading="$business->payouts_enabled ? 'Payouts are on' : 'Get paid through Stripe'">
        @if ($business->payouts_enabled)
            <p style="font-size: 0.875rem;">You're paid {{ 100 - config('payments.fee_percent') }}% of each job, 48 hours after you mark it done. Stripe sends the money to your bank on your payout schedule.</p>
        @elseif (! $this->stripeReady())
            <p style="font-size: 0.875rem;">ESIAYI is still setting up payments. You'll be able to connect your bank here soon.</p>
        @else
            <p style="font-size: 0.875rem;">Stripe checks your identity and takes your bank details on its own secure pages; ESIAYI never sees them. It takes about five minutes. Customers can't book you until it's done.</p>
        @endif
    </x-filament::section>

    @if ($this->payouts()->isNotEmpty())
        <x-filament::section heading="Recent payouts">
            <table style="width: 100%; font-size: 0.875rem;">
                @foreach ($this->payouts() as $payout)
                    <tr style="border-top: 1px solid rgba(127, 127, 127, 0.2);">
                        <td style="padding: 0.5rem 0;">{{ Format::when($payout->booking->starts_at) }}</td>
                        <td style="padding: 0.5rem 0;">{{ $payout->booking->reference }}</td>
                        <td style="padding: 0.5rem 0; text-align: right;">{{ Format::money($payout->amount_pence - $payout->reversed_pence) }}</td>
                    </tr>
                @endforeach
            </table>
        </x-filament::section>
    @endif
</x-filament-panels::page>
