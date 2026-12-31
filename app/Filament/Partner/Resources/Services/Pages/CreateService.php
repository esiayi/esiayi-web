<?php

namespace App\Filament\Partner\Resources\Services\Pages;

use App\Filament\Partner\Resources\Services\ServiceResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    protected static bool $canCreateAnother = false;

    protected function getCreateFormAction(): Action
    {
        return Action::make('create')
            ->label('Add')
            ->requiresConfirmation()
            ->modalHeading('Add this service?')
            ->modalDescription("If it's marked bookable, customers can book it straight away.")
            ->modalSubmitActionLabel('Yes, add it')
            ->action(fn () => $this->create())
            ->keyBindings(['mod+s']);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
