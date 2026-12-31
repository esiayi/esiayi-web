@php
    use App\Domain\Accounts\Enums\ServiceMode;
    use App\Domain\Bookings\Enums\BookingStatus;
    use App\Filament\Support\Ui;
    use App\Support\Format;

    /** @var \App\Domain\Bookings\Models\Booking $booking */
    $booking->loadMissing(['items', 'photos', 'events.actor', 'issues', 'review', 'payment', 'payout', 'customer', 'station', 'service', 'business', 'topUps']);
    $paidTopUps = $booking->topUps->where('status', App\Domain\Bookings\Enums\TopUpStatus::Paid);

    $cancelled = in_array($booking->status, [BookingStatus::CancelledByCustomer, BookingStatus::CancelledByDetailer, BookingStatus::Refunded, BookingStatus::Expired], true);
    $steps = array_values(array_filter([
        ['Booked', $booking->confirmed_at, 'heroicon-m-calendar'],
        $booking->mode === ServiceMode::Mobile ? ['On the way', $booking->on_the_way_at, 'heroicon-m-truck'] : null,
        ['Started', $booking->started_at, 'heroicon-m-sparkles'],
        ['Done', $booking->completed_at, 'heroicon-m-check-badge'],
        ['Paid out', $booking->payout?->created_at, 'heroicon-m-banknotes'],
    ]));
    $current = collect($steps)->search(fn ($step) => $step[1] === null);
    $openIssue = $booking->issues->firstWhere('status', 'open');
    $paid = $booking->payment?->status->isPaid() ?? false;
    $refunded = $booking->payment?->refunded_pence ?? 0;
    $reversed = $booking->payout?->reversed_pence ?? 0;
    $payoutDue = $booking->completed_at?->addHours(config('payments.payout_delay_hours'));
    // Same sum as PayDetailer: a refund before the payout comes off the detailer's share pro rata.
    $expected = $paid ? intdiv($booking->detailer_share_pence * ($booking->payment->amount_pence - $refunded), max(1, $booking->payment->amount_pence)) : $booking->detailer_share_pence;
    $before = $booking->photos->where('stage', 'before');
    $after = $booking->photos->where('stage', 'after');
    $share = $forStaff ? "Detailer's share" : 'Your share';
    $stripe = 'https://dashboard.stripe.com/'.(str_starts_with((string) config('services.stripe.secret'), 'sk_live') ? '' : 'test/');

    $payoutLine = match (true) {
        $booking->payout !== null => 'Paid '.Format::money($booking->payout->amount_pence).' on '.Format::local($booking->payout->created_at)->format('j M Y'),
        $cancelled => 'No payout',
        $openIssue !== null => 'On hold: the customer reported a problem',
        $booking->payment?->disputed_at !== null => 'On hold: the card payment is disputed',
        $booking->completed_at !== null && ! $booking->business->payouts_enabled => 'Waiting for payouts to be connected',
        $payoutDue !== null => Format::money($expected).' due '.Format::local($payoutDue)->format('D j M, H:i'),
        default => 'Paid '.config('payments.payout_delay_hours').' hours after the job is done',
    };
@endphp

<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
    <div class="min-w-0 space-y-6">
        <div class="esy-card overflow-hidden">
            <div class="flex flex-wrap items-start justify-between gap-x-6 gap-y-4 p-6">
                <div class="min-w-0">
                    <p class="esy-label">{{ Format::local($booking->starts_at)->format('l j F Y') }}</p>
                    <p class="esy-num mt-1.5 text-[2rem] font-semibold leading-none text-gray-950 dark:text-white">
                        {{ Format::local($booking->starts_at)->format('H:i') }}<span class="text-xl font-medium text-gray-400"> to {{ Format::local($booking->ends_at)->format('H:i') }}</span>
                    </p>
                    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                        {{ $booking->service?->name ?? $booking->items->first()?->name }} · {{ Format::duration($booking->duration_min) }} · {{ $booking->mode === ServiceMode::Mobile ? $booking->postcode : ($booking->station?->name ?? 'At the unit') }}
                        @if ($forStaff) · {{ $booking->business->name }} @endif
                    </p>
                </div>
                <div class="flex flex-col items-start gap-2 sm:items-end">
                    {{ Ui::plate($booking->vehicle_registration, large: true) }}
                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ collect([$booking->vehicle_description, $booking->size_class->label()])->filter()->join(' · ') }}</p>
                    @if ($booking->size_unsure)
                        <p class="max-w-56 text-xs text-warning-600 sm:text-right dark:text-warning-400">The customer wasn't sure of the size. Check it when you see the car.</p>
                    @endif
                </div>
            </div>

            <div class="border-t border-[var(--esy-line)] bg-gray-50/60 px-6 py-5 dark:bg-white/[0.015]">
                @if ($cancelled)
                    @php $last = $booking->events->sortByDesc('id')->first(); @endphp
                    <div class="flex flex-wrap items-center gap-3">
                        <x-filament::badge :color="$booking->status->color()" size="lg">{{ $booking->status->label() }}</x-filament::badge>
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ $last ? Format::local($last->created_at)->format('D j M, H:i') : '' }}@if ($last?->note) · {{ $last->note }}@endif
                        </p>
                    </div>
                @else
                    <ol class="flex items-start" aria-label="Progress">
                        @foreach ($steps as $i => [$label, $at, $icon])
                            <li class="relative flex flex-1 flex-col items-center text-center">
                                @unless ($loop->first)
                                    <span @class(['absolute top-4 right-1/2 -z-0 h-0.5 w-full -translate-y-1/2', 'bg-primary-500' => $at, 'bg-gray-200 dark:bg-white/10' => ! $at])></span>
                                @endunless
                                <span @class([
                                    'relative z-10 flex size-8 items-center justify-center rounded-full',
                                    'bg-primary-600 text-white shadow-sm shadow-primary-600/30' => $at,
                                    'bg-white text-primary-600 ring-2 ring-primary-500 dark:bg-gray-900' => ! $at && $i === $current,
                                    'bg-white text-gray-400 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10' => ! $at && $i !== $current,
                                ])>
                                    <x-filament::icon :icon="$at ? 'heroicon-m-check' : $icon" class="size-4" />
                                </span>
                                <p @class(['mt-2 text-[0.8125rem] font-semibold', 'text-gray-950 dark:text-white' => $at || $i === $current, 'text-gray-400' => ! $at && $i !== $current])>{{ $label }}</p>
                                <p class="esy-num text-xs text-gray-500">{{ $at ? Format::local($at)->format('D j M, H:i') : ($i === $current ? 'Next' : '') }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>

        <x-filament::section heading="The job">
            <dl class="grid gap-x-8 gap-y-5 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500">Where</dt>
                    <dd class="mt-1 font-medium text-gray-950 dark:text-white">
                        @if ($booking->mode === ServiceMode::Mobile)
                            {{ collect([$booking->address_line_1, $booking->address_line_2, $booking->town, $booking->postcode])->filter()->join(', ') }}
                        @else
                            {{ $forStaff ? 'At the unit' : 'At your unit' }}
                        @endif
                    </dd>
                    <dd class="text-gray-600 dark:text-gray-300">{{ $booking->station?->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Customer's notes</dt>
                    <dd class="mt-1 text-gray-950 dark:text-white">{{ $booking->customer_notes ?: 'None' }}</dd>
                </div>
            </dl>

            <table class="mt-6 w-full text-sm">
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($booking->items as $item)
                        <tr>
                            <td class="py-2 text-gray-600 dark:text-gray-300">{{ $item->name }}@if ($item->duration_min) <span class="text-gray-400">· {{ Format::duration($item->duration_min) }}</span>@endif</td>
                            <td class="py-2 text-right text-gray-950 dark:text-white">{{ Format::money($item->price_pence) }}</td>
                        </tr>
                    @endforeach
                    <tr class="font-semibold text-gray-950 dark:text-white">
                        <td class="pt-3">Total</td>
                        <td class="pt-3 text-right">{{ Format::money($booking->total_pence) }}</td>
                    </tr>
                </tbody>
            </table>
        </x-filament::section>

        @foreach ($booking->topUps as $topUp)
            <x-filament::section heading="Bigger car">
                <x-slot name="afterHeader">
                    <x-filament::badge :color="match ($topUp->status->value) { 'paid' => 'success', 'pending' => 'warning', default => 'gray' }">{{ match ($topUp->status->value) { 'paid' => 'Paid', 'pending' => 'Waiting for the customer', default => 'Done at booked price' } }}</x-filament::badge>
                </x-slot>
                <p class="text-sm text-gray-950 dark:text-white">{{ $topUp->from_size->label() }} to {{ $topUp->to_size->label() }}: {{ Format::money($topUp->amount_pence) }} more{{ $topUp->requester ? ', asked by '.$topUp->requester->name : '' }}.</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                    @if ($topUp->status->value === 'pending')
                        {{ $forStaff ? 'The job can\'t start until the customer pays or the detailer waives it.' : 'We\'ve emailed the customer. You can start once they\'ve paid, or do it at the booked price.' }}
                    @elseif ($topUp->status->value === 'paid')
                        Paid {{ Format::local($topUp->paid_at)->format('D j M, H:i') }}. {{ $share }} of it: {{ Format::money($topUp->detailer_share_pence) }}{{ $topUp->stripe_transfer_id ? ', paid out' : ', paid with the job' }}.
                    @else
                        Waived {{ Format::local($topUp->waived_at)->format('D j M, H:i') }}.
                    @endif
                </p>
            </x-filament::section>
        @endforeach

        @if ($booking->photos->isNotEmpty())
            <x-filament::section heading="Before and after">
                <div class="grid gap-6 sm:grid-cols-2">
                    @foreach (['Before' => $before, 'After' => $after] as $label => $photos)
                        <div>
                            <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $label }} <span class="font-normal text-gray-500">{{ $photos->count() }} {{ Str::plural('photo', $photos->count()) }}</span></p>
                            @if ($photos->isNotEmpty())
                                <div class="mt-2 grid grid-cols-3 gap-2">
                                    @foreach ($photos as $photo)
                                        <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-lg ring-1 ring-gray-950/5 transition hover:opacity-90 dark:ring-white/10">
                                            <img src="{{ $photo->url() }}" alt="{{ $label }} photo" class="aspect-square w-full object-cover" loading="lazy">
                                        </a>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-2 text-sm text-gray-500">None yet.</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if ($booking->detailer_notes)
                    <div class="mt-5 rounded-lg bg-gray-50 p-4 text-sm dark:bg-white/5">
                        <p class="font-semibold text-gray-950 dark:text-white">{{ $forStaff ? 'Note from the detailer' : 'Your note to the customer' }}</p>
                        <p class="mt-1 text-gray-700 dark:text-gray-300">{{ $booking->detailer_notes }}</p>
                    </div>
                @endif
            </x-filament::section>
        @endif

        @if ($booking->review)
            <x-filament::section heading="Review">
                <p class="text-lg tracking-wider text-amber-500" aria-label="{{ $booking->review->rating }} out of 5">{{ str_repeat('★', $booking->review->rating) }}<span class="text-gray-300 dark:text-gray-600">{{ str_repeat('★', 5 - $booking->review->rating) }}</span></p>
                <p class="mt-2 text-sm text-gray-700 dark:text-gray-300">{{ $booking->review->comment ?: 'No comment.' }}</p>
                <p class="mt-1 text-xs text-gray-500">{{ $booking->customer?->name }}, {{ Format::local($booking->review->created_at)->format('j M Y') }}@if ($booking->review->hidden_at) · Hidden from the public page @endif</p>
            </x-filament::section>
        @endif

        @foreach ($booking->issues as $issue)
            <x-filament::section heading="Problem reported">
                <x-slot name="afterHeader">
                    <x-filament::badge :color="$issue->status === 'open' ? 'warning' : 'success'">{{ $issue->status === 'open' ? 'Open' : 'Resolved' }}</x-filament::badge>
                </x-slot>
                <p class="text-sm text-gray-500">The customer said, {{ Format::local($issue->created_at)->format('D j M, H:i') }}</p>
                <p class="mt-1 text-sm text-gray-950 dark:text-white">{{ $issue->description }}</p>
                @if ($issue->resolution)
                    <p class="mt-4 text-sm text-gray-500">Outcome{{ $issue->resolved_at ? ', '.Format::local($issue->resolved_at)->format('D j M') : '' }}</p>
                    <p class="mt-1 text-sm text-gray-950 dark:text-white">{{ $issue->resolution }}@if ($issue->refund_pence) · {{ Format::money($issue->refund_pence) }} refunded @endif</p>
                @else
                    <p class="mt-4 text-sm text-gray-600 dark:text-gray-300">{{ $forStaff ? 'Waiting for a decision. The payout is on hold until it\'s resolved.' : 'ESIAYI is looking into it. Your payout for this job waits until it\'s resolved.' }}</p>
                @endif
            </x-filament::section>
        @endforeach

        @if ($booking->payment?->status->isPaid() && (App\Domain\Bookings\Actions\SendBookingMessage::isOpen($booking) || $booking->messages()->exists()))
            <x-filament::section :heading="$forStaff ? 'Messages' : 'Messages with the customer'">
                <livewire:booking-chat :booking="$booking" :as="$forStaff ? 'staff' : 'detailer'" :key="'chat-'.$booking->id" />
            </x-filament::section>
        @endif

        <x-filament::section heading="Timeline">
            <ol class="relative space-y-5 border-s border-gray-200 ps-5 dark:border-white/10">
                @foreach ($booking->events->sortBy('id') as $event)
                    <li class="relative">
                        <span class="absolute -start-[1.6rem] top-1 size-2.5 rounded-full bg-primary-500 ring-4 ring-white dark:ring-gray-900"></span>
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $event->to_status->label() }}</p>
                        <p class="text-xs text-gray-500">
                            {{ Format::local($event->created_at)->format('D j M, H:i') }}@if ($event->actor) · {{ $event->actor->name }}@endif
                        </p>
                        @if ($event->note)<p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $event->note }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </x-filament::section>
    </div>

    <div class="grid content-start gap-6 md:grid-cols-2 xl:order-none xl:grid-cols-1">
        <div class="esy-card p-5">
            <div class="flex items-center justify-between gap-3">
                <x-filament::badge :color="$booking->status->color()" size="lg">{{ $booking->status->label() }}</x-filament::badge>
                <span class="font-mono text-xs font-medium tracking-wide text-gray-500">{{ $booking->reference }}</span>
            </div>
            @if ($forStaff)
                <div class="mt-4 flex items-center gap-3">
                    {{ Ui::avatar($booking->business->name, 36) }}
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $booking->business->name }}</p>
                        <p class="text-xs text-gray-500">Detailer</p>
                    </div>
                </div>
            @endif
        </div>

        <x-filament::section heading="Customer">
            <div class="flex items-center gap-3">
                {{ Ui::avatar($booking->customer?->name, 36) }}
                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $booking->customer?->name }}</p>
            </div>
            @if ($booking->customer?->phone)
                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->customer->phone) }}" class="mt-1 block text-sm text-primary-600 hover:underline dark:text-primary-400">{{ $booking->customer->phone }}</a>
            @endif
            @if ($forStaff)
                <a href="mailto:{{ $booking->customer?->email }}" class="mt-1 block text-sm text-primary-600 hover:underline dark:text-primary-400">{{ $booking->customer?->email }}</a>
            @endif
        </x-filament::section>

        <x-filament::section heading="Money">
            <p class="esy-label">{{ $share }}</p>
            <p class="esy-num mt-1 text-[1.75rem] font-semibold leading-none text-gray-950 dark:text-white">{{ Format::money($booking->detailer_share_pence + $paidTopUps->sum('detailer_share_pence')) }}</p>
            <dl class="mt-5 space-y-2.5 border-t border-[var(--esy-line)] pt-4 text-sm">
                <div class="flex justify-between gap-4"><dt class="text-gray-500">Customer paid</dt><dd class="text-gray-950 dark:text-white">{{ $paid ? Format::money($booking->payment->amount_pence) : 'Not yet' }}</dd></div>
                @if ($refunded)
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">Refunded to customer</dt><dd class="whitespace-nowrap text-gray-950 dark:text-white">−{{ Format::money($refunded) }}</dd></div>
                @endif
                <div class="flex justify-between gap-4"><dt class="text-gray-500">ESIAYI fee ({{ rtrim(rtrim(number_format($booking->fee_percent ?? config('payments.fee_percent'), 2), '0'), '.') }}%{{ $booking->fee_kind ? ', '.App\Domain\Payments\Support\FeePolicy::label($booking->fee_kind) : '' }})</dt><dd class="text-gray-950 dark:text-white">{{ Format::money($booking->fee_pence) }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-gray-100 pt-2.5 font-semibold dark:border-white/5"><dt class="text-gray-950 dark:text-white">{{ $share }}</dt><dd class="text-gray-950 dark:text-white">{{ Format::money($booking->detailer_share_pence) }}</dd></div>
                @if ($paidTopUps->isNotEmpty())
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">Bigger car, paid on top</dt><dd class="whitespace-nowrap text-gray-950 dark:text-white">+{{ Format::money($paidTopUps->sum('amount_pence')) }}</dd></div>
                    <div class="flex justify-between gap-4 font-semibold"><dt class="text-gray-950 dark:text-white">{{ $share }} of it</dt><dd class="whitespace-nowrap text-gray-950 dark:text-white">{{ Format::money($paidTopUps->sum('detailer_share_pence')) }}</dd></div>
                @endif
                @if ($reversed)
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">Taken back after a refund</dt><dd class="whitespace-nowrap text-gray-950 dark:text-white">−{{ Format::money($reversed) }}</dd></div>
                @elseif (! $booking->payout && $expected < $booking->detailer_share_pence)
                    <div class="flex justify-between gap-4"><dt class="text-gray-500">{{ $forStaff ? 'Their part' : 'Your part' }} of the refund</dt><dd class="whitespace-nowrap text-gray-950 dark:text-white">−{{ Format::money($booking->detailer_share_pence - $expected) }}</dd></div>
                @endif
            </dl>
            <p @class(['mt-4 rounded-lg px-3 py-2 text-sm', 'bg-success-50 text-success-700 dark:bg-success-500/10 dark:text-success-400' => $booking->payout, 'bg-warning-50 text-warning-700 dark:bg-warning-500/10 dark:text-warning-400' => ! $booking->payout && str_starts_with($payoutLine, 'On hold'), 'bg-gray-50 text-gray-700 dark:bg-white/5 dark:text-gray-300' => ! $booking->payout && ! str_starts_with($payoutLine, 'On hold')])>{{ $payoutLine }}</p>
        </x-filament::section>

        @if ($forStaff && $booking->payment)
            <x-filament::section heading="In Stripe">
                <dl class="space-y-2 text-sm">
                    <div>
                        <dt class="text-gray-500">Payment</dt>
                        <dd><a href="{{ $stripe }}payments/{{ $booking->payment->stripe_payment_intent_id }}" target="_blank" rel="noopener" class="break-all font-mono text-xs text-primary-600 hover:underline dark:text-primary-400">{{ $booking->payment->stripe_payment_intent_id }}</a></dd>
                    </div>
                    @if ($booking->payout)
                        <div>
                            <dt class="text-gray-500">Transfer to detailer</dt>
                            <dd><a href="{{ $stripe }}connect/transfers/{{ $booking->payout->stripe_transfer_id }}" target="_blank" rel="noopener" class="break-all font-mono text-xs text-primary-600 hover:underline dark:text-primary-400">{{ $booking->payout->stripe_transfer_id }}</a></dd>
                        </div>
                    @endif
                </dl>
            </x-filament::section>
        @endif
    </div>
</div>
