<?php

namespace App\Filament\Support;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Actions\RequestSizeTopUp;
use App\Domain\Bookings\Actions\WaiveSizeTopUp;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\JobPhoto;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Payments\Actions\RefundPayment;
use App\Support\Format;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/** Booking actions, shared by the bookings lists and the booking pages in both panels. */
final class BookingActions
{
    /** For the booking page: the next job-day step first, the rarely needed ones in a menu. @return list<Action|ActionGroup> */
    public static function forDetailer(): array
    {
        return [
            self::onTheWay(), self::start(), self::complete(), self::biggerCar(), self::waiveTopUp(),
            ActionGroup::make([self::detailerCancel(), self::blockCustomer()])
                ->label('More')
                ->icon(Heroicon::OutlinedEllipsisHorizontal)
                ->color('gray')
                ->button(),
        ];
    }

    /** For a row in the bookings list: the job-day steps up front, everything else in a menu. @return list<Action|ActionGroup> */
    public static function forDetailerRow(): array
    {
        return [self::onTheWay(), self::start(), self::complete(), ActionGroup::make([self::biggerCar(), self::waiveTopUp(), self::detailerCancel(), self::blockCustomer()])];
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
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed && ! $record->pendingTopUp())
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

    public static function biggerCar(): Action
    {
        return Action::make('biggerCar')
            ->label('Car is bigger')
            ->icon(Heroicon::OutlinedArrowsPointingOut)
            ->color('gray')
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed && ! $record->pendingTopUp())
            ->modalHeading('The car is bigger than booked')
            ->modalDescription(fn (Booking $record) => "Booked as {$record->size_class->label()}".($record->size_unsure ? ', and the customer wasn\'t sure' : '').'. Pick the real size and we\'ll ask the customer to pay the difference, worked out from your prices. You can start once they\'ve paid.')
            ->modalSubmitActionLabel('Ask the customer to pay')
            ->schema(fn (Booking $record) => [
                Select::make('size')
                    ->label('Real size')
                    ->options(self::biggerSizes($record))
                    ->required(),
            ])
            ->action(function (Booking $record, array $data, RequestSizeTopUp $request) {
                try {
                    $topUp = $request($record, SizeClass::from($data['size']), auth()->user());
                    Notification::make()->success()->title('We\'ve asked the customer to pay '.Format::money($topUp->amount_pence))->body('You can start once they\'ve paid. We\'ll email you.')->send();
                } catch (\DomainException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            })
            ->after(fn (Booking $record) => $record->refresh());
    }

    public static function waiveTopUp(): Action
    {
        return Action::make('waiveTopUp')
            ->label('Do it at the booked price')
            ->icon(Heroicon::OutlinedHandThumbUp)
            ->color('gray')
            ->visible(fn (Booking $record) => $record->pendingTopUp() !== null)
            ->requiresConfirmation()
            ->modalHeading('Do the job at the booked price?')
            ->modalDescription(fn (Booking $record) => 'The customer won\'t need to pay the '.Format::money($record->pendingTopUp()->amount_pence).' difference, and you can start straight away.')
            ->modalSubmitActionLabel('Yes, booked price')
            ->action(fn (Booking $record, WaiveSizeTopUp $waive) => $waive($record->pendingTopUp()))
            ->after(fn (Booking $record) => $record->refresh());
    }

    /** @return array<string, string> bigger sizes this service is priced for, with what the customer would pay on top */
    private static function biggerSizes(Booking $record): array
    {
        $cases = SizeClass::cases();
        $booked = array_search($record->size_class, $cases, true);

        return collect(array_slice($cases, $booked + 1))
            ->mapWithKeys(function (SizeClass $size) use ($record) {
                try {
                    $difference = RequestSizeTopUp::difference($record, $size);
                } catch (\DomainException) {
                    return [];
                }

                return $difference > 0 ? [$size->value => "{$size->label()} (customer pays ".Format::money($difference).' more)'] : [];
            })
            ->all();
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

    public static function blockCustomer(): Action
    {
        return Action::make('blockCustomer')
            ->label('Don\'t take this customer again')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('gray')
            ->visible(fn (Booking $record) => $record->customer && ! $record->business->hasBlocked($record->customer))
            ->requiresConfirmation()
            ->modalHeading('Stop taking bookings from this customer?')
            ->modalDescription('They won\'t be able to book you again. This booking isn\'t affected, and ESIAYI can see the reason.')
            ->modalSubmitActionLabel('Yes, stop their bookings')
            ->schema([Textarea::make('reason')->label('Reason, for ESIAYI only')->required()->maxLength(500)])
            ->action(function (Booking $record, array $data) {
                DB::table('blocked_customers')->insertOrIgnore([
                    'detailer_business_id' => $record->detailer_business_id, 'user_id' => $record->customer_id,
                    'blocked_by' => auth()->id(), 'reason' => $data['reason'], 'created_at' => now(), 'updated_at' => now(),
                ]);
                Notification::make()->success()->title('Done. They can\'t book you again.')->send();
            });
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
