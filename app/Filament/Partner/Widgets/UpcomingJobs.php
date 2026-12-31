<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Filament\Partner\Resources\Bookings\BookingResource;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingJobs extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return PartnerStats::canView();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Coming up')
            ->query(Filament::getTenant()->bookings()->getQuery()
                ->with(['service', 'station'])
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress])
                ->where('ends_at', '>=', now()))
            ->defaultSort('starts_at')
            ->recordUrl(fn (Booking $record) => BookingResource::getUrl('view', ['record' => $record]))
            ->paginated([5])
            ->emptyStateHeading('Nothing booked yet')
            ->emptyStateDescription('New bookings appear here, and we email you each one.')
            ->columns([
                TextColumn::make('starts_at')->label('When')->dateTime('D j M, H:i'),
                TextColumn::make('service.name')->label('Service')->placeholder('Removed service'),
                TextColumn::make('vehicle_registration')->label('Car')->description(fn (Booking $b) => $b->size_class->label()),
                TextColumn::make('station.name')->label('On')->description(fn (Booking $b) => $b->mode === ServiceMode::Mobile ? $b->postcode : 'At the unit'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (BookingStatus $state) => $state->label())->color(fn (BookingStatus $state) => $state->color()),
            ])
            ->headerActions([
                Action::make('all')->label('All bookings')->link()->url(BookingResource::getUrl()),
            ]);
    }
}
