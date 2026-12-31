<?php

namespace App\Filament\Widgets;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Filament\Resources\Bookings\BookingResource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TodaysJobs extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $tz = config('app.display_timezone');

        return $table
            ->heading('Today across the marketplace')
            ->query(Booking::query()
                ->with(['business', 'customer'])
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut])
                ->whereBetween('starts_at', [now($tz)->startOfDay(), now($tz)->endOfDay()]))
            ->defaultSort('starts_at')
            ->emptyStateHeading('No jobs today')
            ->paginated(false)
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('starts_at')->label('Time')->dateTime('H:i'),
                TextColumn::make('business.name')->label('Detailer'),
                TextColumn::make('customer.name')->label('Customer'),
                TextColumn::make('vehicle_registration')->label('Car'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
            ]);
    }
}
