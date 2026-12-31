<?php

namespace App\Filament\Resources\DetailerBusinesses\Pages;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Payments\Support\PlatformReport;
use App\Filament\Resources\DetailerBusinesses\DetailerBusinessResource;
use App\Filament\Support\StatusTabs;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListDetailerBusinesses extends ListRecords
{
    protected static string $resource = DetailerBusinessResource::class;

    protected ?string $subheading = 'Businesses selling on ESIAYI. Approve new ones once their insurance checks out.';

    public function getTabs(): array
    {
        return StatusTabs::make(fn () => DetailerBusinessResource::getEloquentQuery(), [
            'waiting' => ['Waiting for approval', [BusinessStatus::Pending], 'warning'],
            'live' => ['Approved', [BusinessStatus::Approved]],
            'paused' => ['Suspended or refused', [BusinessStatus::Suspended, BusinessStatus::Rejected]],
        ]);
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'all';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('hmrcReport')
                ->label('HMRC seller report')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('gray')
                ->modalHeading('Download the HMRC seller report')
                ->modalDescription('Each business, what it was paid and ESIAYI\'s fees, by quarter. Due to HMRC by 31 January for the year before. Check for missing seller details first.')
                ->modalSubmitActionLabel('Download CSV')
                ->schema([
                    Select::make('year')
                        ->options(collect(range(now()->year, now()->year - 3))->mapWithKeys(fn (int $y) => [$y => $y])->all())
                        ->default(now()->subMonths(1)->year)
                        ->required(),
                ])
                ->action(function (array $data): StreamedResponse {
                    $year = (int) $data['year'];

                    return response()->streamDownload(function () use ($year) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, PlatformReport::HEADER);
                        foreach (PlatformReport::rows($year) as $row) {
                            fputcsv($out, $row);
                        }
                        fclose($out);
                    }, "esiayi-hmrc-sellers-{$year}.csv", ['Content-Type' => 'text/csv']);
                }),
        ];
    }
}
