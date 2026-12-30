{{-- Inline styles: Filament's compiled CSS only has the classes Filament itself uses. --}}
<x-filament-widgets::widget>
    <x-filament::section
        :heading="$complete ? 'Customers can book you' : 'Before customers can book you'"
        :description="'Status: ' . $business->status->label() . ($business->status_reason ? ': ' . $business->status_reason : '')"
    >
        <ul style="list-style: none; margin: 0; padding: 0;">
            @foreach ($checks as $check)
                <li style="display: flex; gap: 0.75rem; align-items: flex-start; padding: 0.75rem 0; {{ $loop->first ? '' : 'border-top: 1px solid rgba(127, 127, 127, 0.2);' }}">
                    <x-filament::icon
                        :icon="$check['done'] ? 'heroicon-o-check-circle' : 'heroicon-o-minus-circle'"
                        style="width: 1.25rem; height: 1.25rem; flex-shrink: 0; color: {{ $check['done'] ? 'var(--success-600)' : 'var(--gray-400)' }};"
                    />
                    <div>
                        <p style="margin: 0; font-size: 0.875rem; font-weight: 500;">
                            @if (! $check['done'] && isset($links[$check['key']]))
                                <a href="{{ $links[$check['key']] }}" style="color: var(--primary-600); text-decoration: underline;">{{ $check['label'] }}</a>
                            @else
                                {{ $check['label'] }}
                            @endif
                        </p>
                        @unless ($check['done'])
                            <p style="margin: 0.125rem 0 0; font-size: 0.875rem; color: var(--gray-500);">{{ $check['hint'] }}</p>
                        @endunless
                    </div>
                </li>
            @endforeach
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
