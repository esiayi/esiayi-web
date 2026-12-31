<?php

namespace App\Filament\Resources\Issues\Pages;

use App\Filament\Resources\Issues\IssueResource;
use App\Filament\Support\StatusTabs;
use Filament\Resources\Pages\ListRecords;

class ListIssues extends ListRecords
{
    protected static string $resource = IssueResource::class;

    protected ?string $subheading = 'Problems customers reported after a job. The detailer\'s payout waits until you decide.';

    public function getTabs(): array
    {
        return StatusTabs::make(fn () => IssueResource::getEloquentQuery(), [
            'open' => ['Open', ['open'], 'danger'],
            'resolved' => ['Resolved', ['resolved']],
        ]);
    }
}
