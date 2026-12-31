<?php

namespace App\Filament\Partner\Resources\Services\Schemas;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\AddOn;
use App\Domain\Catalogue\Models\Service;
use App\Filament\Partner\Resources\AddOns\AddOnResource;
use App\Filament\Support\Money;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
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
                            ->schema(self::priceFields()),
                    ]),
                Section::make('Levels')
                    ->columnSpanFull()
                    ->description('Offer a higher level of this service, such as Advanced, with its own prices and what\'s included. Customers pick a level when they book. Leave empty for a single level.')
                    ->collapsible()
                    ->schema([
                        TextInput::make('level_name')
                            ->label('Name of the level above')
                            ->placeholder(Service::BASE_LEVEL)
                            ->helperText('What customers see for the prices above, next to your other levels.')
                            ->maxLength(40),
                        Repeater::make('levels')
                            ->relationship(modifyQueryUsing: fn (Builder $query) => $query->orderBy('id'))
                            ->addActionLabel('Add a level')
                            ->itemLabel(fn (array $state) => $state['level_name'] ?? null)
                            ->collapsible()
                            ->defaultItems(0)
                            ->schema([
                                TextInput::make('level_name')
                                    ->label('Level name')
                                    ->placeholder('Advanced')
                                    ->required()
                                    ->maxLength(40),
                                Textarea::make('description')
                                    ->label("What's included")
                                    ->placeholder('Everything in the level above, plus a machine polish and wax')
                                    ->rows(2),
                                Toggle::make('is_active')
                                    ->label('Bookable')
                                    ->default(true),
                                Repeater::make('prices')
                                    ->label('Prices by car size')
                                    ->relationship(modifyQueryUsing: fn (Builder $query) => $query->orderBy('id'))
                                    ->columns(3)
                                    ->minItems(1)
                                    ->defaultItems(1)
                                    ->addActionLabel('Add a car size')
                                    ->schema(self::priceFields()),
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

    /** @return list<Component|Field> */
    private static function priceFields(): array
    {
        return [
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
        ];
    }
}
