<?php

namespace App\Filament\Partner\Resources\Services\Schemas;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\AddOn;
use App\Filament\Partner\Resources\AddOns\AddOnResource;
use App\Filament\Support\Money;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        $businessMode = Filament::getTenant()->service_mode;
        $modes = ServiceMode::optionsFor($businessMode);

        return $schema
            ->components([
                Section::make('Service')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('service_category_id')
                            ->label('Type of service')
                            ->relationship('category', 'name', fn (Builder $query) => $query->where('is_active', true)->orderBy('sort'))
                            ->required(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(120),
                        Select::make('mode')
                            ->label('Where you do it')
                            ->options($modes)
                            ->default(count($modes) === 1 ? array_key_first($modes) : null)
                            ->required(),
                        Toggle::make('is_active')
                            ->label('Bookable')
                            ->default(true)
                            ->inline(false),
                        Textarea::make('description')
                            ->label("What's included")
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
                Section::make('Prices by car size')
                    ->columnSpanFull()
                    ->description("Add each car size you take and leave out the ones you don't. ".SizeClass::guide())
                    ->schema([
                        Repeater::make('prices')
                            ->hiddenLabel()
                            ->relationship(modifyQueryUsing: fn (Builder $query) => $query->orderBy('id'))
                            ->columns(3)
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel('Add a car size')
                            ->schema([
                                Select::make('size_class')
                                    ->label('Car size')
                                    ->options(SizeClass::labels())
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->distinct()
                                    ->required(),
                                Money::input('price_pence'),
                                TextInput::make('duration_min')
                                    ->label('Time it takes')
                                    ->numeric()
                                    ->suffix('min')
                                    ->step(15)
                                    ->minValue(15)
                                    ->maxValue(4320)
                                    ->required(),
                            ]),
                    ]),
                Section::make('Add-ons customers can choose')
                    ->columnSpanFull()
                    ->description('Extras customers can tick when they book this service, such as pet hair removal. Pick ones you already offer or create a new one here.')
                    ->schema([
                        Select::make('addOns')
                            ->hiddenLabel()
                            ->multiple()
                            ->preload()
                            ->relationship('addOns', 'name', fn (Builder $query) => $query->whereBelongsTo(Filament::getTenant(), 'business')->where('is_active', true)->orderBy('name'))
                            ->getOptionLabelFromRecordUsing(fn (AddOn $record) => "{$record->name} (+".Money::format($record->price_pence).", {$record->duration_min} min)")
                            ->placeholder('Choose add-ons')
                            ->createOptionForm(AddOnResource::fields())
                            ->createOptionModalHeading('New add-on')
                            ->createOptionUsing(fn (array $data) => AddOn::create([...$data, 'detailer_business_id' => Filament::getTenant()->getKey()])->getKey()),
                    ]),
            ]);
    }
}
