@php
    use App\Domain\Bookings\Models\BookingMessage;
    use App\Support\Format;
    $name = fn ($m) => match ($m->sender_role) {
        BookingMessage::STAFF => 'ESIAYI',
        BookingMessage::DETAILER => $booking->business->name,
        default => $m->sender->name,
    };
@endphp
<div wire:poll.15s>
    <div class="max-h-96 space-y-3 overflow-y-auto">
        @forelse ($messages as $m)
            @php $mine = $m->sender_role === $as; @endphp
            <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}" wire:key="msg-{{ $m->id }}">
                <div class="max-w-[80%] rounded-2xl px-4 py-2.5 text-sm {{ $mine ? 'bg-sky-600 text-white' : 'bg-zinc-100 text-zinc-900 dark:bg-white/10 dark:text-white' }}">
                    <p class="whitespace-pre-line">{{ $m->body }}</p>
                    <p class="mt-1 text-[11px] {{ $mine ? 'text-sky-100' : 'text-zinc-500' }}">{{ $mine ? 'You' : $name($m) }} · {{ Format::local($m->created_at)->format('D j M, H:i') }}</p>
                </div>
            </div>
        @empty
            <p class="text-sm text-zinc-500">No messages yet. {{ $as === BookingMessage::CUSTOMER ? 'Ask about parking, access or anything about the car.' : 'Ask the customer about parking, access or the car.' }}</p>
        @endforelse
    </div>

    @if ($open)
        <form wire:submit="send" class="mt-4 flex items-end gap-2">
            <label for="chat-body-{{ $booking->id }}" class="sr-only">Message</label>
            <textarea id="chat-body-{{ $booking->id }}" wire:model="body" rows="2" maxlength="1000" placeholder="Write a message"
                      class="block w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm text-zinc-900 focus:border-zinc-900 focus:outline-none dark:border-white/10 dark:bg-white/5 dark:text-white"></textarea>
            <button class="shrink-0 rounded-lg bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-zinc-700 dark:bg-white dark:text-zinc-900" wire:loading.attr="disabled">Send</button>
        </form>
        @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        <p class="mt-2 text-xs text-zinc-500">Keep messages and payments on ESIAYI so the booking stays covered by the ESIAYI Guarantee.</p>
    @else
        <p class="mt-4 text-xs text-zinc-500">Messages for this booking are closed.</p>
    @endif
</div>
