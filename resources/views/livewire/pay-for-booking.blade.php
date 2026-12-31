<div>
    @if ($problem)
        <p class="text-sm text-zinc-700">{{ $problem }}</p>
    @else
        {{-- Link stays off: its "save my information" box reads as a step customers can't skip. --}}
        <div
            wire:ignore
            x-data="{
                stripe: null, elements: null, paying: false, error: null,
                async init() {
                    if (! window.Stripe) {
                        await new Promise((resolve, reject) => {
                            const s = document.createElement('script');
                            s.src = 'https://js.stripe.com/v3/';
                            s.onload = resolve; s.onerror = reject;
                            document.head.appendChild(s);
                        });
                    }
                    this.stripe = window.Stripe(@js($publishableKey));
                    this.elements = this.stripe.elements({
                        clientSecret: @js($clientSecret),
                        appearance: { theme: 'stripe', variables: { colorPrimary: '#0369a1', colorText: '#0a0c10', borderRadius: '12px', fontFamily: '-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, Helvetica Neue, Arial, sans-serif' } },
                    });
                    this.elements.create('payment', { layout: 'tabs', wallets: { link: 'never' }, paymentMethodOrder: ['apple_pay', 'google_pay', 'card'], defaultValues: { billingDetails: @js($billingDetails) } }).mount(this.$refs.element);
                },
                earlyStart: false,
                async pay() {
                    this.paying = true; this.error = null;
                    if (@js($needsEarlyStart)) { await $wire.requestEarlyStart(); }
                    const { error } = await this.stripe.confirmPayment({ elements: this.elements, confirmParams: { return_url: @js($returnUrl) } });
                    // Only reached when the payment didn't go through; on success Stripe sends the customer to the return page.
                    this.error = error.message; this.paying = false;
                },
            }"
        >
            <div x-ref="element" class="min-h-24"></div>
            <p x-show="error" x-text="error" class="mt-3 text-sm text-red-600"></p>
            {{-- Paying is the moment the contract is made, so the terms and the request to start within 14 days are stated here. --}}
            @if ($forTopUp)
                <p class="mt-5 text-sm text-zinc-600">This pays for the bigger size only. The rest of your booking is already paid.</p>
            @else
                <p class="mt-5 text-sm text-zinc-600">By paying you agree to the <a href="{{ route('legal.terms') }}" class="link" target="_blank">customer terms</a>@if ($withCar) and the <a href="{{ route('legal.hire') }}" class="link" target="_blank">courtesy car hire terms</a>@endif. ESIAYI takes this payment on behalf of the detailer.</p>
            @endif
            @if ($needsEarlyStart)
                <label class="mt-4 flex items-start gap-3 rounded-lg border border-zinc-200 p-3 text-sm text-zinc-700">
                    <input type="checkbox" x-model="earlyStart" class="mt-0.5 accent-ink">
                    <span>I want the job done on {{ $startsOn }}, inside my 14-day period to cancel. I understand I can still cancel as the terms say, but not once the job is done.</span>
                </label>
            @endif
            <button type="button" x-on:click="pay" x-bind:disabled="paying || ! elements{{ $needsEarlyStart ? ' || ! earlyStart' : '' }}" class="btn btn-primary mt-4 w-full">
                <span x-show="! paying">Pay {{ $amount }} now</span>
                <span x-show="paying">Paying…</span>
            </button>
            <p class="mt-2 text-center text-xs text-zinc-500">Payments are handled by Stripe. ESIAYI never sees your card details.</p>
        </div>
    @endif
</div>
