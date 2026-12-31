<?php

namespace App\Filament\Resources\DetailerBusinesses;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\DetailerBusinesses\Pages\ListDetailerBusinesses;
use App\Filament\Resources\DetailerBusinesses\Pages\ViewDetailerBusiness;
use App\Filament\Resources\DetailerBusinesses\Schemas\DetailerBusinessInfolist;
use App\Filament\Resources\DetailerBusinesses\Tables\DetailerBusinessesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class DetailerBusinessResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = DetailerBusiness::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketplace';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'Detailers';

    protected static ?string $modelLabel = 'detailer';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $waiting = DetailerBusiness::where('status', BusinessStatus::Pending)->count();

        return $waiting > 0 ? (string) $waiting : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return DetailerBusinessInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DetailerBusinessesTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDetailerBusinesses::route('/'),
            'view' => ViewDetailerBusiness::route('/{record}'),
        ];
    }
}
