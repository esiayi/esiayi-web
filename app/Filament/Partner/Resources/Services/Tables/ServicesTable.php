<?php

namespace App\Filament\Partner\Resources\Services\Tables;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Filament\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ServicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('parent_service_id')->with('category')->withMin('prices', 'price_pence')->withCount(['prices', 'levels']))
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Type'),
                TextColumn::make('mode')
                    ->label('Where')
                    ->formatStateUsing(fn (ServiceMode $state) => $state->label()),
                TextColumn::make('prices_min_price_pence')
                    ->label('From')
                    ->formatStateUsing(fn (?int $state) => Money::format($state)),
                TextColumn::make('prices_count')
                    ->label('Car sizes'),
                TextColumn::make('levels_count')
                    ->label('Levels')
                    ->formatStateUsing(fn (int $state) => $state + 1),
                IconColumn::make('is_active')
                    ->label('Bookable')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
