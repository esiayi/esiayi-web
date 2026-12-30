<x-auth-card title="Create an account" subtitle="Detailers sign up through the detailer portal instead.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <x-field name="name" label="Name" :value="old('name')" required autofocus autocomplete="name" />
        <x-field name="email" label="Email" type="email" :value="old('email')" required autocomplete="email" />
        <x-field name="password" label="Password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
        <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <button class="btn btn-primary w-full">Create account</button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-600">Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a></p>
</x-auth-card>
