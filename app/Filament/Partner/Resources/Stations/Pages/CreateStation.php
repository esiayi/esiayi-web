<?php

namespace App\Filament\Partner\Resources\Stations\Pages;

use App\Filament\Partner\Resources\Stations\StationResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStation extends CreateRecord
{
    protected static string $resource = StationResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
