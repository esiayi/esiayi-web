<?php

namespace App\Filament\Partner\Resources\Services;

use App\Domain\Catalogue\Models\Service;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Partner\Resources\Services\Pages\CreateService;
use App\Filament\Partner\Resources\Services\Pages\EditService;
use App\Filament\Partner\Resources\Services\Pages\ListServices;
use App\Filament\Partner\Resources\Services\Schemas\ServiceForm;
use App\Filament\Partner\Resources\Services\Tables\ServicesTable;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ServiceResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return ServiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServicesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServices::route('/'),
            'create' => CreateService::route('/create'),
            'edit' => EditService::route('/{record}/edit'),
        ];
    }
}
