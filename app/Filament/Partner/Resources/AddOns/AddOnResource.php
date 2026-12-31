<?php

namespace App\Filament\Partner\Resources\AddOns;

use App\Domain\Catalogue\Models\AddOn;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\AddOns\Pages\ManageAddOns;
use App\Filament\Support\Money;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddOnResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = AddOn::class;

    protected static ?string $navigationLabel = 'Add-ons';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlusCircle;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'add-on';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components(self::fields());
    }

    /** The add-on fields, shared with the "create add-on" option inside the service form. */
    public static function fields(): array
    {
        return [
            TextInput::make('name')
                ->placeholder('Pet hair removal')
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            Money::input('price_pence'),
            TextInput::make('duration_min')
                ->label('Extra time')
                ->numeric()
                ->suffix('min')
                ->step(5)
                ->minValue(0)
                ->maxValue(480)
                ->default(15)
                ->required(),
            Textarea::make('description')
                ->rows(2)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label('Offered')
                ->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('price_pence')
                    ->label('Price')
                    ->formatStateUsing(fn (int $state) => Money::format($state)),
                TextColumn::make('duration_min')
                    ->label('Extra time')
                    ->suffix(' min'),
                IconColumn::make('is_active')
                    ->label('Offered')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAddOns::route('/'),
        ];
    }
}
