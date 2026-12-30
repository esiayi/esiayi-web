<?php

namespace App\Filament\Partner\Resources\Bookings;

use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings;
use App\Filament\Support\BookingViews;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BookingResource extends Resource
{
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
            ->recordActions([
                ViewAction::make()->slideOver(),
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
                    ->modalHeading('Cancel this booking?')
                    ->modalDescription('The customer gets a full refund and an email with your reason. ESIAYI is told too.')
                    ->schema([Textarea::make('reason')->label('Reason for the customer')->required()->maxLength(500)])
                    ->action(function (Booking $record, array $data, CancelBooking $cancel) {
                        $cancel($record, BookingStatus::CancelledByDetailer, auth()->user(), $data['reason']);
                        Notification::make()->success()->title('Cancelled and refunded')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/')];
    }
}
