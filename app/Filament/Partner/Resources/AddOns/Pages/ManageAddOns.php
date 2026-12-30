<?php

namespace App\Filament\Partner\Resources\AddOns\Pages;

use App\Filament\Partner\Resources\AddOns\AddOnResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageAddOns extends ManageRecords
{
    protected static string $resource = AddOnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
