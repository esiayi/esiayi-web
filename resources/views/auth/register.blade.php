<x-auth-card title="Create an account" subtitle="Detailers sign up through the detailer portal instead.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-field name="name" label="Name" :value="old('name')" required autofocus autocomplete="name" />
        <x-field name="email" label="Email" type="email" :value="old('email')" required autocomplete="email" />
        <x-field name="password" label="Password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
        <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <div>
            <label class="flex items-start gap-3 text-sm text-zinc-700">
                <input type="checkbox" name="terms" value="1" class="mt-0.5 size-4 accent-ink" @checked(old('terms')) required>
                <span>I'm 18 or over and agree to the <a href="{{ route('legal.terms') }}" class="link" target="_blank">customer terms</a>. The <a href="{{ route('legal.privacy') }}" class="link" target="_blank">privacy policy</a> explains how we use your information.</span>
            </label>
            @error('terms') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <button class="btn btn-primary w-full">Create account</button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-600">Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a></p>
</x-auth-card>
