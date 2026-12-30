<?php

namespace App\Filament\Partner\Resources\Stations\Schemas;

use App\Domain\Scheduling\Enums\StationKind;
use App\Domain\Scheduling\Models\OpeningHour;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StationForm
{
    public static function configure(Schema $schema): Schema
    {
        $mode = Filament::getTenant()->service_mode;
        $kinds = collect(StationKind::cases())
            ->filter(fn (StationKind $k) => $k === StationKind::Van ? $mode->coversMobile() : $mode->coversUnit())
            ->mapWithKeys(fn (StationKind $k) => [$k->value => $k->label()])
            ->all();

        return $schema
            ->components([
                Section::make('Van or bay')
                    ->columnSpanFull()
                    ->description('Each one can take one job at a time. Add a second van or bay to take two jobs at once.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->placeholder('Van 1')
                            ->required()
                            ->maxLength(60),
                        Select::make('kind')
                            ->label('Type')
                            ->options($kinds)
                            ->default(count($kinds) === 1 ? array_key_first($kinds) : null)
                            ->required(),
                        TextInput::make('travel_buffer_min')
                            ->label('Gap between jobs')
                            ->helperText('Kept free after each job, for travel or getting ready.')
                            ->numeric()
                            ->suffix('min')
                            ->step(5)
                            ->minValue(0)
                            ->maxValue(240)
                            ->default(30)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Taking bookings')
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make('Working hours')
                    ->columnSpanFull()
                    ->description('Tick the days that share the same hours. Add another row for different hours, such as a shorter Saturday.')
                    ->schema([
                        Repeater::make('openingHours')
                            ->hiddenLabel()
                            ->relationship()
                            ->minItems(1)
                            ->default([['days' => [1, 2, 3, 4, 5], 'opens_at' => '09:00', 'closes_at' => '17:00']])
                            ->addActionLabel('Add more hours')
                            ->columns(2)
                            ->schema([
                                CheckboxList::make('days')
                                    ->options(OpeningHour::WEEKDAYS)
                                    ->columns(7)
                                    ->required()
                                    ->columnSpanFull(),
                                TimePicker::make('opens_at')
                                    ->label('From')
                                    ->seconds(false)
                                    ->required(),
                                TimePicker::make('closes_at')
                                    ->label('Until')
                                    ->seconds(false)
                                    ->after('opens_at')
                                    ->validationMessages(['after' => 'Must be later than the start time.'])
                                    ->required(),
                            ]),
                    ]),
            ]);
    }
}
