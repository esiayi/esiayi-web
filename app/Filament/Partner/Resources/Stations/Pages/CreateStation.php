<?php

namespace App\Filament\Partner\Resources\Stations\Pages;

use App\Filament\Partner\Resources\Stations\StationResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateStation extends CreateRecord
{
    protected static string $resource = StationResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return Action::make('create')
            ->label('Add')
            ->requiresConfirmation()
            ->modalHeading('Add this van or bay?')
            ->modalDescription('Its working hours become free times customers can book.')
            ->modalSubmitActionLabel('Yes, add it')
            ->action(fn () => $this->create())
            ->keyBindings(['mod+s']);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
