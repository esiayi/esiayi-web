<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BookingViews;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected ?string $subheading = 'Every booking across the marketplace.';

    public function getTabs(): array
    {
        return BookingViews::tabs(fn () => BookingResource::getEloquentQuery(), forStaff: true);
    }
}
