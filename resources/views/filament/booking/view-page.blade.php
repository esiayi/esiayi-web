<x-filament-panels::page>
    @include('filament.booking.detail', ['booking' => $this->getRecord(), 'forStaff' => $forStaff])
</x-filament-panels::page>
