<?php

namespace App\Filament\Resources\DetailerBusinesses\Pages;

use App\Domain\Accounts\Actions\ChangeBusinessStatus;
use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Filament\Resources\DetailerBusinesses\DetailerBusinessResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewDetailerBusiness extends ViewRecord
{
    protected static string $resource = DetailerBusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->statusAction('approve', 'Approve', 'Approved', BusinessStatus::Approved, 'success', needsReason: false),
            $this->statusAction('reject', 'Reject', 'Rejected', BusinessStatus::Rejected, 'danger'),
            $this->statusAction('suspend', 'Suspend', 'Suspended', BusinessStatus::Suspended, 'danger'),
        ];
    }

    private function statusAction(string $name, string $label, string $done, BusinessStatus $to, string $color, bool $needsReason = true): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->visible(fn (DetailerBusiness $record) => $record->status->canBecome($to))
            ->requiresConfirmation()
            ->modalDescription($needsReason
                ? 'The owner is emailed with your reason.'
                : 'The owner is emailed. Customers can book once the rest of the setup is done.')
            ->schema($needsReason ? [
                Textarea::make('reason')
                    ->label('Reason, shown to the detailer')
                    ->required()
                    ->maxLength(1000),
            ] : [])
            ->action(function (array $data, DetailerBusiness $record) use ($to, $done) {
                app(ChangeBusinessStatus::class)($record, $to, auth()->user(), $data['reason'] ?? null);
                Notification::make()->success()->title("{$done}: {$record->name}")->send();
            });
    }
}
