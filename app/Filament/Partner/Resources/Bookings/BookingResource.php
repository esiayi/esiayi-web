<?php

namespace App\Filament\Partner\Resources\Bookings;

use App\Domain\Bookings\Models\Booking;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings;
use App\Filament\Partner\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Support\BookingActions;
use App\Filament\Support\BookingViews;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BookingResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 0;

    protected static ?string $recordTitleAttribute = 'reference';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return BookingViews::infolist($schema);
    }

    public static function table(Table $table): Table
    {
        return BookingViews::table($table, forStaff: false)
            ->recordUrl(fn (Booking $record) => self::getUrl('view', ['record' => $record]))
            ->recordActions(BookingActions::forDetailerRow());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBookings::route('/'),
            'view' => ViewBooking::route('/{record}'),
        ];
    }
}
