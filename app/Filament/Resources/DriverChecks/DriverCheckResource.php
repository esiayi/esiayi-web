<?php

namespace App\Filament\Resources\DriverChecks;

use App\Domain\Fleet\Actions\ReviewDriverCheck;
use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\DriverChecks\Pages\ListDriverChecks;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class DriverCheckResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = DriverCheck::class;

    protected static string|UnitEnum|null $navigationGroup = 'Courtesy cars';

    protected static ?string $navigationLabel = 'Driver checks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 22;

    public static function canAccess(): bool
    {
        return config('fleet.enabled') && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $waiting = DriverCheck::where('status', DriverCheckStatus::Pending)->count();

        return $waiting ? (string) $waiting : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        $rules = config('fleet.driver_rules');

        return $schema->columns(2)->components([
            ImageEntry::make('licence_photo_path')->label('Licence photo')->disk(DriverCheck::disk())->visibility('private')->imageHeight(220)->columnSpanFull(),
            TextEntry::make('full_name')->label('Name'),
            TextEntry::make('date_of_birth')->label('Date of birth')->date('j F Y')
                ->helperText(fn (DriverCheck $record) => $record->ageOn(now())." years old. The insurance needs {$rules['min_age']} or over."),
            TextEntry::make('licence_number')->label('Licence number')->copyable(),
            TextEntry::make('check_code')->label('DVLA check code')->copyable()
                ->helperText('Use it with the licence number on GOV.UK\'s licence checking service. Codes last 21 days.'),
            TextEntry::make('points_declared')->label('Points they declared')->helperText("Insurance allows up to {$rules['max_points']}. Confirm against DVLA."),
            TextEntry::make('created_at')->label('Sent')->dateTime('j M Y, H:i'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Sent')->dateTime('j M, H:i')->sortable(),
                TextColumn::make('full_name')->label('Name')->searchable(),
                TextColumn::make('date_of_birth')->label('Age')->formatStateUsing(fn ($state, DriverCheck $record) => $record->ageOn(now())),
                TextColumn::make('points_declared')->label('Points'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (DriverCheckStatus $state) => $state->label())
                    ->color(fn (DriverCheckStatus $state) => match ($state) {
                        DriverCheckStatus::Pending => 'warning', DriverCheckStatus::Approved => 'success', default => 'danger'
                    }),
                TextColumn::make('approved_until')->label('Valid until')->date('j M Y')->placeholder(''),
            ])
            ->filters([
                SelectFilter::make('status')->options(collect(DriverCheckStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))->default('pending'),
            ])
            ->recordActions([
                ViewAction::make()->slideOver(),
                Action::make('approve')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->visible(fn (DriverCheck $record) => $record->status === DriverCheckStatus::Pending)
                    ->requiresConfirmation()
                    ->modalDescription('Only once you\'ve checked the licence and points with DVLA and they meet the insurer\'s rules.')
                    ->action(function (DriverCheck $record, ReviewDriverCheck $review) {
                        try {
                            $review->approve($record, auth()->user());
                            Notification::make()->success()->title('Approved')->send();
                        } catch (\DomainException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
                Action::make('reject')
                    ->label('Refuse')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->visible(fn (DriverCheck $record) => $record->status === DriverCheckStatus::Pending)
                    ->schema([Textarea::make('reason')->label('Reason for the customer')->required()->maxLength(500)])
                    ->action(function (DriverCheck $record, array $data, ReviewDriverCheck $review) {
                        $review->reject($record, auth()->user(), $data['reason']);
                        Notification::make()->success()->title('Refused, and the customer has been told')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListDriverChecks::route('/')];
    }
}
