<x-auth-card title="Reset your password" subtitle="We'll email you a link to choose a new one.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" :value="old('email')" required autofocus autocomplete="email" />
        <button class="btn btn-primary w-full">Email me a link</button>
    </form>
</x-auth-card>
