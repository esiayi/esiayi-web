<?php

namespace App\Filament\Resources\DetailerBusinesses\Tables;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DetailerBusinessesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('owners'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('owner')
                    ->state(fn (DetailerBusiness $record) => $record->owners->first()?->email),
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
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(BusinessStatus::cases())->mapWithKeys(fn (BusinessStatus $s) => [$s->value => $s->label()])),
            ])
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
