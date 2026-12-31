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
                    this.elements.create('payment', { layout: 'tabs', wallets: { link: 'never' }, defaultValues: { billingDetails: @js($billingDetails) } }).mount(this.$refs.element);
                },
                async pay() {
                    this.paying = true; this.error = null;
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
                <p class="mt-5 text-sm text-zinc-600">By paying you agree to the <a href="{{ route('legal.terms') }}" class="link" target="_blank">customer terms</a>@if ($withCar) and the <a href="{{ route('legal.hire') }}" class="link" target="_blank">courtesy car hire terms</a>@endif, and ask for the job to be done on the date you chose. You can still cancel as the terms explain.</p>
            @endif
            <button type="button" x-on:click="pay" x-bind:disabled="paying || ! elements" class="btn btn-primary mt-4 w-full">
                <span x-show="! paying">Pay now</span>
                <span x-show="paying">Paying…</span>
            </button>
            <p class="mt-2 text-center text-xs text-zinc-500">Payments are handled by Stripe. ESIAYI never sees your card details.</p>
        </div>
    @endif
</div>
