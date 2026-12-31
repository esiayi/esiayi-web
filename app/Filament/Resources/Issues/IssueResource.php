<?php

namespace App\Filament\Resources\Issues;

use App\Domain\Bookings\Actions\ResolveIssue;
use App\Domain\Bookings\Models\BookingIssue;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Issues\Pages\ListIssues;
use App\Filament\Support\Money;
use App\Support\Format;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class IssueResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = BookingIssue::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketplace';

    protected static ?string $navigationLabel = 'Problems';

    protected static ?string $modelLabel = 'problem';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $open = BookingIssue::where('status', 'open')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['booking.business', 'booking.payment', 'raiser']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Reported')->dateTime('D j M, H:i')->sortable(),
                TextColumn::make('booking.reference')->label('Booking')->searchable(),
                TextColumn::make('booking.business.name')->label('Detailer'),
                TextColumn::make('raiser.name')->label('Customer'),
                TextColumn::make('description')->wrap()->limit(120),
                TextColumn::make('status')->badge()->formatStateUsing(fn (string $state) => ucfirst($state))->color(fn (string $state) => $state === 'open' ? 'warning' : 'success'),
                TextColumn::make('refund_pence')->label('Refunded')->formatStateUsing(fn (int $state) => $state ? Format::money($state) : '')->alignEnd(),
            ])
            ->emptyStateIcon('heroicon-o-face-smile')
            ->emptyStateHeading('No problems here')
            ->emptyStateDescription('When a customer reports a problem after a job, it shows here.')
            ->recordActions([
                Action::make('resolve')
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (BookingIssue $record) => $record->isOpen())
                    ->modalDescription(fn (BookingIssue $record) => 'The customer gets your message by email. The detailer\'s payout goes ahead after this, less their share of any refund.')
                    ->schema(fn (BookingIssue $record) => [
                        Textarea::make('resolution')->label('Message to the customer')->required()->maxLength(2000),
                        Money::input('refund_pence', 'Refund')->required(false)->minValue(0)->default(0)
                            ->maxValue(($record->booking->payment?->refundablePence() ?? 0) / 100)
                            ->helperText('Up to '.Format::money($record->booking->payment?->refundablePence() ?? 0).'. Leave at 0 for no refund.'),
                    ])
                    ->action(function (BookingIssue $record, array $data, ResolveIssue $resolve) {
                        $resolve($record, auth()->user(), $data['resolution'], (int) ($data['refund_pence'] ?? 0));
                        Notification::make()->success()->title('Resolved')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListIssues::route('/')];
    }
}
