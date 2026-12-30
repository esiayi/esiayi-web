<?php

namespace App\Filament\Partner\Resources\TimeOffs\Pages;

use App\Filament\Partner\Resources\TimeOffs\TimeOffResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTimeOffs extends ManageRecords
{
    protected static string $resource = TimeOffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
