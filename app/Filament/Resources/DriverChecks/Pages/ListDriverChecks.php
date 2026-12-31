<?php

namespace App\Filament\Resources\DriverChecks\Pages;

use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Filament\Resources\DriverChecks\DriverCheckResource;
use App\Filament\Support\StatusTabs;
use Filament\Resources\Pages\ListRecords;

class ListDriverChecks extends ListRecords
{
    protected static string $resource = DriverCheckResource::class;

    protected ?string $subheading = 'Licence checks for customers who want a courtesy car.';

    public function getTabs(): array
    {
        return StatusTabs::make(fn () => DriverCheckResource::getEloquentQuery(), [
            'waiting' => ['Waiting', [DriverCheckStatus::Pending], 'warning'],
            'approved' => ['Approved', [DriverCheckStatus::Approved]],
            'refused' => ['Not approved', [DriverCheckStatus::Rejected]],
        ]);
    }
}
