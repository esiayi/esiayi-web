<?php

namespace App\Filament\Support;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\JobPhoto;
use App\Domain\Payments\Actions\RefundPayment;
use App\Support\Format;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/** Booking actions, shared by the bookings lists and the booking pages in both panels. */
final class BookingActions
{
    /** @return list<Action> */
    public static function forDetailer(): array
    {
        return [self::onTheWay(), self::start(), self::complete(), self::detailerCancel()];
    }

    /** @return list<Action> */
    public static function forStaff(): array
    {
        return [self::refund(), self::staffCancel()];
    }

    public static function onTheWay(): Action
    {
        return Action::make('onTheWay')
            ->label('On my way')
            ->icon(Heroicon::OutlinedTruck)
            ->color('info')
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed && $record->mode === ServiceMode::Mobile && ! $record->on_the_way_at)
            ->requiresConfirmation()
            ->modalHeading('Tell the customer you\'re on the way?')
            ->modalDescription('We\'ll email them straight away.')
            ->modalSubmitActionLabel('Yes, I\'m on my way')
            ->action(fn (Booking $record, JobProgress $progress) => $progress->onTheWay($record, auth()->user()))
            ->after(fn (Booking $record) => $record->refresh());
    }

    public static function start(): Action
    {
        return Action::make('start')
            ->label('Start')
            ->icon(Heroicon::OutlinedPlay)
            ->color('primary')
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
            ->modalHeading('Start the job')
            ->modalDescription('Take photos of the car as you find it: all four sides and anything already damaged. They protect you and the customer if there\'s a dispute later.')
            ->modalSubmitActionLabel('Start the job')
            ->schema(fn (Booking $record) => [self::photosField($record, 'Before photos')])
            ->action(function (Booking $record, array $data, JobProgress $progress) {
                try {
                    $progress->start($record, auth()->user(), array_values($data['photos']));
                    Notification::make()->success()->title('Started. The customer has been told.')->send();
                } catch (\DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            })
            ->after(fn (Booking $record) => $record->refresh());
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('Mark done')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Booking $record) => $record->status === BookingStatus::InProgress)
            ->modalHeading('Finish the job')
            ->modalDescription('The customer gets the photos and your note. You\'re paid '.config('payments.payout_delay_hours').' hours later if they don\'t report a problem.')
            ->modalSubmitActionLabel('Mark as done')
            ->schema(fn (Booking $record) => [
                self::photosField($record, 'After photos'),
                Textarea::make('notes')->label('Note for the customer')->placeholder('What you did, and anything they should know for next time')->rows(3)->maxLength(1000),
            ])
            ->action(function (Booking $record, array $data, JobProgress $progress) {
                $progress->complete($record, auth()->user(), array_values($data['photos']), $data['notes'] ?? null);
                Notification::make()->success()->title('Done. The customer has been told.')->send();
            })
            ->after(fn (Booking $record) => $record->refresh());
    }

    public static function detailerCancel(): Action
    {
        return Action::make('cancel')
            ->label('Cancel')
            ->color('danger')
            ->icon(Heroicon::OutlinedXCircle)
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
            ->modalHeading('Cancel this booking?')
            ->modalDescription('The customer gets a full refund and an email with your reason. ESIAYI is told too.')
            ->modalSubmitActionLabel('Yes, cancel and refund')
            ->schema([Textarea::make('reason')->label('Reason for the customer')->required()->maxLength(500)])
            ->action(function (Booking $record, array $data, CancelBooking $cancel) {
                $cancel($record, BookingStatus::CancelledByDetailer, auth()->user(), $data['reason']);
                Notification::make()->success()->title('Cancelled and refunded')->send();
            })
            ->after(fn (Booking $record) => $record->refresh());
    }

    public static function refund(): Action
    {
        return Action::make('refund')
            ->icon(Heroicon::OutlinedReceiptRefund)
            ->color('warning')
            ->visible(fn (Booking $record) => ($record->payment?->refundablePence() ?? 0) > 0)
            ->modalHeading('Refund the customer')
            ->modalDescription(fn (Booking $record) => 'Up to '.Format::money($record->payment->refundablePence()).'. If the detailer has been paid, their share of the refund is taken back from them.')
            ->modalSubmitActionLabel('Refund')
            ->schema(fn (Booking $record) => [
                Money::input('amount_pence', 'Amount')->default($record->payment->refundablePence())->maxValue($record->payment->refundablePence() / 100),
                Textarea::make('reason')->required()->maxLength(500),
            ])
            ->action(function (Booking $record, array $data, RefundPayment $refund) {
                $refund($record, (int) $data['amount_pence'], $data['reason'], auth()->user());
                Notification::make()->success()->title('Refunded '.Format::money((int) $data['amount_pence']))->send();
            })
            ->after(fn (Booking $record) => $record->refresh());
    }

    public static function staffCancel(): Action
    {
        return Action::make('cancel')
            ->label('Cancel')
            ->color('danger')
            ->icon(Heroicon::OutlinedXCircle)
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
            ->modalHeading('Cancel this booking?')
            ->modalDescription('The customer is refunded in full and emailed.')
            ->modalSubmitActionLabel('Yes, cancel and refund')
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
            })
            ->after(fn (Booking $record) => $record->refresh());
    }

    private static function photosField(Booking $record, string $label): FileUpload
    {
        return FileUpload::make('photos')
            ->label($label)
            ->image()
            ->multiple()
            ->minFiles(1)
            ->maxFiles(12)
            ->maxSize(10240)
            ->disk(JobPhoto::disk())
            ->directory("job-photos/{$record->id}")
            ->visibility('private')
            ->required();
    }
}
