<?php

namespace App\Filament\Partner\Resources\Services\Tables;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Filament\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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
                    ->weight('semibold')
                    ->description(fn ($record) => $record->category?->name)
                    ->searchable(),
                TextColumn::make('mode')
                    ->label('Where')
                    ->formatStateUsing(fn (ServiceMode $state) => $state->label()),
                TextColumn::make('prices_min_price_pence')
                    ->label('From')
                    ->weight('semibold')
                    ->formatStateUsing(fn (?int $state) => Money::format($state)),
                TextColumn::make('prices_count')
                    ->label('Car sizes')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('levels_count')
                    ->label('Levels')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (int $state) => $state + 1),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Bookable' : 'Hidden')
                    ->color(fn (bool $state) => $state ? 'success' : 'gray'),
            ])
            ->emptyStateIcon('heroicon-o-sparkles')
            ->emptyStateHeading('Add your first service')
            ->emptyStateDescription('Set a price and time for each car size you take. Customers can book as soon as you\'re approved.')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
