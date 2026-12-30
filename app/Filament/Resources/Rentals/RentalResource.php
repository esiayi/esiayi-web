<?php

namespace App\Filament\Resources\Rentals;

use App\Domain\Bookings\Models\JobPhoto;
use App\Domain\Fleet\Actions\CarHandover;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\Rental;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Rentals\Pages\ListRentals;
use App\Filament\Support\Money;
use App\Support\Format;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RentalResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Rental::class;

    protected static string|UnitEnum|null $navigationGroup = 'Courtesy cars';

    protected static ?string $navigationLabel = 'Hires';

    protected static ?string $modelLabel = 'hire';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?int $navigationSort = 21;

    public static function canAccess(): bool
    {
        return config('fleet.enabled') && parent::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['car', 'booking.business', 'customer']))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label('Pickup')->dateTime('D j M, H:i')->sortable(),
                TextColumn::make('ends_at')->label('Back by')->dateTime('H:i'),
                TextColumn::make('car.registration')->label('Car')->description(fn (Rental $r) => $r->car->make_model),
                TextColumn::make('customer.name')->label('Customer')->searchable(),
                TextColumn::make('booking.business.name')->label('At'),
                TextColumn::make('status')->badge()->formatStateUsing(fn (RentalStatus $state) => $state->label())->color(fn (RentalStatus $state) => $state->color()),
                TextColumn::make('deposit_status')->label('Deposit')->placeholder('Not taken')->formatStateUsing(fn (?string $state) => ucfirst((string) $state)),
                TextColumn::make('damage_charged_pence')->label('Damage')->formatStateUsing(fn (int $state) => $state ? Format::money($state) : '')->alignEnd(),
            ])
            ->filters([
                Filter::make('open')->label('Not finished')->default()->query(fn (Builder $query) => $query->whereIn('status', [RentalStatus::Reserved, RentalStatus::CheckedOut, RentalStatus::Returned])),
                SelectFilter::make('status')->options(collect(RentalStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->recordActions([
                Action::make('handOver')
                    ->label('Hand over')
                    ->icon(Heroicon::OutlinedKey)
                    ->visible(fn (Rental $record) => $record->status === RentalStatus::Reserved)
                    ->modalDescription(fn (Rental $record) => 'A '.Format::money($record->deposit_pence).' deposit is held on the customer\'s card when you submit. Check their licence matches the driver check.')
                    ->schema(fn (Rental $record) => [
                        ...self::inspectionFields($record, 'handover'),
                        TextInput::make('signed_name')->label('Customer\'s full name')->required()->maxLength(120)->default($record->customer->name),
                        Checkbox::make('agreed')->label('The customer has read and agreed to the hire terms')->accepted()->required(),
                    ])
                    ->action(function (Rental $record, array $data, CarHandover $handover) {
                        $handover->handOver($record, auth()->user(), self::inspection($data), $data['signed_name']);
                        $record->refresh();
                        $record->deposit_status === 'held'
                            ? Notification::make()->success()->title('Handed over, deposit held')->send()
                            : Notification::make()->warning()->title('Handed over, but the deposit hold failed')->body('Take the deposit another way before the car leaves.')->send();
                    }),
                Action::make('takeBack')
                    ->label('Take back')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->visible(fn (Rental $record) => $record->status === RentalStatus::CheckedOut)
                    ->modalDescription('Compare with the handover photos. With no damage, the deposit is released.')
                    ->schema(fn (Rental $record) => [
                        ...self::inspectionFields($record, 'return'),
                        Toggle::make('damage')->label('New damage')->live(),
                        Money::input('damage_pence', 'Charge for damage')->required(fn (Get $get) => (bool) $get('damage'))->visible(fn (Get $get) => (bool) $get('damage'))
                            ->helperText('Up to '.Format::money($record->deposit_pence).' comes off the deposit hold; anything more is charged to the saved card.'),
                    ])
                    ->action(function (Rental $record, array $data, CarHandover $handover) {
                        $handover->takeBack($record, auth()->user(), self::inspection($data), ($data['damage'] ?? false) ? (int) $data['damage_pence'] : 0);
                        Notification::make()->success()->title('Car back')->send();
                    }),
            ]);
    }

    private static function inspectionFields(Rental $record, string $stage): array
    {
        return [
            FileUpload::make('photos')->label('Photos: all four sides and the dashboard')->image()->multiple()->minFiles(1)->maxFiles(12)->maxSize(10240)
                ->disk(JobPhoto::disk())->directory("fleet/{$record->id}/{$stage}")->visibility('private')->required(),
            Select::make('fuel_eighths')->label('Fuel')->options(collect(range(0, 8))->mapWithKeys(fn ($n) => [$n => $n === 8 ? 'Full' : ($n === 0 ? 'Empty' : "{$n}/8")]))->required(),
            TextInput::make('mileage')->numeric()->minValue($record->car->mileage)->default($record->car->mileage)->required(),
            Textarea::make('notes')->label('Notes, including any marks already there')->rows(2),
        ];
    }

    private static function inspection(array $data): array
    {
        return ['fuel_eighths' => (int) $data['fuel_eighths'], 'mileage' => (int) $data['mileage'], 'photos' => array_values($data['photos']), 'notes' => $data['notes'] ?? null];
    }

    public static function getPages(): array
    {
        return ['index' => ListRentals::route('/')];
    }
}
