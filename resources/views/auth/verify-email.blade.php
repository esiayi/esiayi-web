<x-auth-card title="Check your email" subtitle="We sent you a link to confirm your address. Open it to carry on.">
    @if (session('status') === 'verification-link-sent')
        <p class="mb-4 text-sm text-emerald-700">We've sent a new link.</p>
    @endif
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button class="btn btn-secondary w-full">Send the link again</button>
    </form>
</x-auth-card>
