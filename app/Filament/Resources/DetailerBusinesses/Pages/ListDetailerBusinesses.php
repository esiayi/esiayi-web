<?php

namespace App\Filament\Resources\DetailerBusinesses\Pages;

use App\Filament\Resources\DetailerBusinesses\DetailerBusinessResource;
use Filament\Resources\Pages\ListRecords;

class ListDetailerBusinesses extends ListRecords
{
    protected static string $resource = DetailerBusinessResource::class;
}
