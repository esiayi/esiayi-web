<?php

namespace App\Filament\Resources\DetailerBusinesses\Tables;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Filament\Support\Ui;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class DetailerBusinessesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('owners'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->formatStateUsing(fn (string $state) => new HtmlString('<span class="inline-flex items-center gap-2.5">'.Ui::avatar($state, 30).'<span class="font-medium">'.e($state).'</span></span>'))
                    ->html()
                    ->searchable(),
                TextColumn::make('owner')
                    ->state(fn (DetailerBusiness $record) => $record->owners->first()?->email)
                    ->color('gray'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (BusinessStatus $state) => $state->label())
                    ->color(fn (BusinessStatus $state) => self::statusColor($state)),
                TextColumn::make('service_mode')
                    ->label('Works')
                    ->formatStateUsing(fn (ServiceMode $state) => $state->label()),
                TextColumn::make('base_postcode')
                    ->label('Postcode'),
                TextColumn::make('created_at')
                    ->label('Signed up')
                    ->date('j M Y')
                    ->sortable(),
            ])
            ->emptyStateIcon('heroicon-o-building-storefront')
            ->emptyStateHeading('No detailers here')
            ->emptyStateDescription('Detailers sign up from the partner portal and show here for approval.')
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function statusColor(BusinessStatus $status): string
    {
        return match ($status) {
            BusinessStatus::Pending => 'warning',
            BusinessStatus::Approved => 'success',
            BusinessStatus::Rejected, BusinessStatus::Suspended => 'danger',
        };
    }
}
