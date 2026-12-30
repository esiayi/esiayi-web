<?php

namespace App\Filament\Partner\Resources\Bookings;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\JobPhoto;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings;
use App\Filament\Support\BookingViews;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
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
                Action::make('onTheWay')
                    ->label('On my way')
                    ->icon(Heroicon::OutlinedTruck)
                    ->color('info')
                    ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed && $record->mode === ServiceMode::Mobile && ! $record->on_the_way_at)
                    ->requiresConfirmation()
                    ->modalDescription('We\'ll email the customer that you\'re on the way.')
                    ->action(fn (Booking $record, JobProgress $progress) => $progress->onTheWay($record, auth()->user())),
                Action::make('start')
                    ->label('Start')
                    ->icon(Heroicon::OutlinedPlay)
                    ->color('primary')
                    ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
                    ->modalHeading('Start the job')
                    ->modalDescription('Take photos of the car as you find it: all four sides and anything already damaged.')
                    ->schema(fn (Booking $record) => [self::photosField($record, 'Before photos')])
                    ->action(function (Booking $record, array $data, JobProgress $progress) {
                        try {
                            $progress->start($record, auth()->user(), array_values($data['photos']));
                        } catch (\DomainException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('complete')
                    ->label('Mark done')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(fn (Booking $record) => $record->status === BookingStatus::InProgress)
                    ->modalHeading('Finish the job')
                    ->modalDescription('The customer gets the photos and your note. You\'re paid '.config('payments.payout_delay_hours').' hours later if they don\'t report a problem.')
                    ->schema(fn (Booking $record) => [
                        self::photosField($record, 'After photos'),
                        Textarea::make('notes')->label('Note for the customer')->rows(3)->maxLength(1000),
                    ])
                    ->action(function (Booking $record, array $data, JobProgress $progress) {
                        $progress->complete($record, auth()->user(), array_values($data['photos']), $data['notes'] ?? null);
                        Notification::make()->success()->title('Done. The customer has been told.')->send();
                    }),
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

    public static function getPages(): array
    {
        return ['index' => ListBookings::route('/')];
    }
}
