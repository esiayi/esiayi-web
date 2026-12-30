<?php

namespace App\Filament\Resources\Bookings;

use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Actions\RefundPayment;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Support\BookingViews;
use App\Filament\Support\Money;
use App\Support\Format;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class BookingResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Booking::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 2;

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
        return BookingViews::table($table, forStaff: true)
            ->recordActions([
                ViewAction::make()->slideOver(),
                Action::make('refund')
                    ->icon(Heroicon::OutlinedReceiptRefund)
                    ->color('warning')
                    ->visible(fn (Booking $record) => ($record->payment?->refundablePence() ?? 0) > 0)
                    ->modalDescription(fn (Booking $record) => 'Up to '.Format::money($record->payment->refundablePence()).'. If the detailer has been paid, their share of the refund is taken back from them.')
                    ->schema(fn (Booking $record) => [
                        Money::input('amount_pence', 'Amount')->default($record->payment->refundablePence())->maxValue($record->payment->refundablePence() / 100),
                        Textarea::make('reason')->required()->maxLength(500),
                    ])
                    ->action(function (Booking $record, array $data, RefundPayment $refund) {
                        $refund($record, (int) $data['amount_pence'], $data['reason'], auth()->user());
                        Notification::make()->success()->title('Refunded '.Format::money((int) $data['amount_pence']))->send();
                    }),
                Action::make('cancel')
                    ->label('Cancel')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
                    ->modalDescription('The customer is refunded in full and emailed.')
                    ->schema([
                        Select::make('as')->label('Who is cancelling')->required()->options([
                            BookingStatus::CancelledByCustomer->value => 'The customer asked',
                            BookingStatus::CancelledByDetailer->value => 'The detailer can\'t do it',
                        ]),
                        Textarea::make('reason')->label('Reason for the customer')->required()->maxLength(500),
                    ])
                    ->action(function (Booking $record, array $data, CancelBooking $cancel) {
                        $cancel($record, BookingStatus::from($data['as']), auth()->user(), $data['reason']);
                        Notification::make()->success()->title('Cancelled and refunded')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/')];
    }
}
