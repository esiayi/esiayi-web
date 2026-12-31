@php
    use App\Support\Format;

    $business = $this->business();
    $summary = $this->summary();
    $keep = 100 - (float) config('payments.fee_percent');
@endphp
<x-filament-panels::page>
    <div @class([
        'flex flex-col gap-3 rounded-xl px-5 py-4 ring-1 sm:flex-row sm:items-center sm:justify-between',
        'bg-emerald-50 ring-emerald-200 dark:bg-emerald-400/10 dark:ring-emerald-400/20' => $business->payouts_enabled,
        'bg-amber-50 ring-amber-200 dark:bg-amber-400/10 dark:ring-amber-400/20' => ! $business->payouts_enabled,
    ])>
        <div class="flex items-start gap-3">
            <x-filament::icon :icon="$business->payouts_enabled ? 'heroicon-m-check-circle' : 'heroicon-m-banknotes'" @class(['mt-0.5 size-5 shrink-0', 'text-emerald-600 dark:text-emerald-400' => $business->payouts_enabled, 'text-amber-600 dark:text-amber-400' => ! $business->payouts_enabled]) />
            <div>
                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $business->payouts_enabled ? 'Payouts are on' : 'Get paid through Stripe' }}</p>
                <p class="mt-0.5 text-sm text-gray-700 dark:text-gray-300">
                    @if ($business->payouts_enabled)
                        You keep {{ rtrim(rtrim(number_format($keep, 2), '0'), '.') }}% of each job, sent {{ config('payments.payout_delay_hours') }} hours after you mark it done. Stripe then pays your bank on your payout schedule.
                    @elseif (! $this->stripeReady())
                        ESIAYI is still setting up payments. You'll be able to connect your bank here soon.
                    @else
                        Stripe checks your identity and takes your bank details on its own secure pages; ESIAYI never sees them. It takes about five minutes. Customers can't book you until it's done.
                    @endif
                </p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Due to you', $summary['due'], $summary['nextDue'] ? 'Next on '.$summary['nextDue'] : 'Sent 48 h after each job'],
            ['On hold', $summary['held'], 'Problems reported, or payouts not connected'],
            ['Booked, not done yet', $summary['upcoming'], 'Paid after you finish each job'],
            ['Paid this tax year', $summary['paidTaxYear'], Format::money($summary['paidMonth']).' this month'],
        ] as [$label, $pence, $hint])
            <div class="esy-card p-5">
                <p class="text-[0.8125rem] font-medium text-gray-500 dark:text-gray-400">{{ $label }}</p>
                <p class="esy-num mt-1.5 text-[1.625rem] font-semibold leading-none text-gray-950 dark:text-white">{{ Format::money($pence) }}</p>
                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $hint }}</p>
            </div>
        @endforeach
    </div>

    <div>
        <h2 class="mb-3 text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Job by job</h2>
        {{ $this->table }}
    </div>
</x-filament-panels::page>
