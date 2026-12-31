<?php

namespace App\Filament\Partner\Resources\Bookings\Pages;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Partner\Resources\Bookings\BookingResource;
use App\Filament\Support\BookingViews;
use Filament\Resources\Pages\ListRecords;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected ?string $subheading = 'Your jobs. Open one to run it on the day.';

    public function getTabs(): array
    {
        return BookingViews::tabs(fn () => BookingResource::getEloquentQuery()->where('status', '!=', BookingStatus::Expired), forStaff: false);
    }
}
