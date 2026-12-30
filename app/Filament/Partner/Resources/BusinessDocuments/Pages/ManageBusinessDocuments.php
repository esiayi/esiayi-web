<?php

namespace App\Filament\Partner\Resources\BusinessDocuments\Pages;

use App\Filament\Partner\Resources\BusinessDocuments\BusinessDocumentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageBusinessDocuments extends ManageRecords
{
    protected static string $resource = BusinessDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Upload a document')
                ->mutateDataUsing(fn (array $data) => [...$data, 'uploaded_by' => auth()->id()]),
        ];
    }
}
