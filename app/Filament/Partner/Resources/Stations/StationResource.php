<?php

namespace App\Filament\Partner\Resources\Stations;

use App\Domain\Scheduling\Models\Station;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\Stations\Pages\CreateStation;
use App\Filament\Partner\Resources\Stations\Pages\EditStation;
use App\Filament\Partner\Resources\Stations\Pages\ListStations;
use App\Filament\Partner\Resources\Stations\Schemas\StationForm;
use App\Filament\Partner\Resources\Stations\Tables\StationsTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class StationResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Station::class;

    protected static ?string $navigationLabel = 'Vans and bays';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'van or bay';

    protected static ?string $pluralModelLabel = 'vans and bays';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return StationForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StationsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStations::route('/'),
            'create' => CreateStation::route('/create'),
            'edit' => EditStation::route('/{record}/edit'),
        ];
    }
}
