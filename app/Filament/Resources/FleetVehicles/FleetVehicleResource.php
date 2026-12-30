<?php

namespace App\Filament\Resources\FleetVehicles;

use App\Domain\Fleet\Models\FleetVehicle;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\FleetVehicles\Pages\ManageFleetVehicles;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class FleetVehicleResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = FleetVehicle::class;

    protected static string|UnitEnum|null $navigationGroup = 'Courtesy cars';

    protected static ?string $navigationLabel = 'Fleet';

    protected static ?string $modelLabel = 'car';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?int $navigationSort = 20;

    public static function canAccess(): bool
    {
        return config('fleet.enabled') && parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('registration')->required()->maxLength(10)->unique(ignoreRecord: true),
            TextInput::make('make_model')->label('Make and model')->placeholder('Toyota Yaris Hybrid')->required()->maxLength(80),
            Select::make('gearbox')->options(['automatic' => 'Automatic', 'manual' => 'Manual'])->required(),
            Select::make('fuel_type')->options(['petrol' => 'Petrol', 'diesel' => 'Diesel', 'hybrid' => 'Hybrid', 'electric' => 'Electric'])->required(),
            TextInput::make('seats')->numeric()->minValue(2)->maxValue(9)->default(5)->required(),
            TextInput::make('mileage')->numeric()->minValue(0)->required(),
            DatePicker::make('mot_due')->label('MOT due')->required(),
            DatePicker::make('insurance_due')->label('Insurance renews')->required(),
            DatePicker::make('tax_due')->label('Tax due')->required(),
            Toggle::make('on_road')->label('On the road')->helperText('Off the road cars are never offered. The daily check turns this off when a date passes.')->default(true),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        $due = fn (string $column) => TextColumn::make($column)->date('j M Y')->sortable()
            ->color(fn (?CarbonInterface $state) => $state?->isBefore(today()->addDays(config('fleet.compliance_warn_days'))) ? 'danger' : null);

        return $table
            ->columns([
                TextColumn::make('registration')->searchable()->weight('bold'),
                TextColumn::make('make_model')->label('Car')->description(fn (FleetVehicle $car) => ucfirst($car->gearbox).', '.$car->fuel_type),
                TextColumn::make('mileage')->numeric(),
                $due('mot_due')->label('MOT'),
                $due('insurance_due')->label('Insurance'),
                $due('tax_due')->label('Tax'),
                IconColumn::make('on_road')->label('On road')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageFleetVehicles::route('/')];
    }
}
