<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BookingActions;
use App\Support\Format;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    protected string $view = 'filament.booking.view-page';

    public function getTitle(): string
    {
        return $this->getRecord()->service?->name ?? 'Booking';
    }

    public function getSubheading(): string
    {
        return $this->getRecord()->reference.' · '.Format::local($this->getRecord()->starts_at)->format('l j F, H:i');
    }

    protected function getHeaderActions(): array
    {
        return BookingActions::forStaff();
    }

    protected function getViewData(): array
    {
        return ['forStaff' => true];
    }
}
