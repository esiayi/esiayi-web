<x-auth-card title="Sign in" subtitle="To book and manage your car's detailing.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="email" label="Email" type="email" :value="old('email')" required autofocus autocomplete="email" />
        <x-field name="password" label="Password" type="password" required autocomplete="current-password" />
        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="rounded border-zinc-300"> Keep me signed in</label>
            <a href="{{ route('password.request') }}" class="link">Forgot password?</a>
        </div>
        <button class="btn btn-primary w-full">Sign in</button>
    </form>
    <p class="mt-6 text-center text-sm text-zinc-600">New to ESIAYI? <a href="{{ route('register') }}" class="link">Create an account</a></p>
</x-auth-card>
