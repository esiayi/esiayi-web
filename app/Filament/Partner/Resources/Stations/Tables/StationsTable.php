<?php

namespace App\Filament\Partner\Resources\Stations\Tables;

use App\Domain\Scheduling\Enums\StationKind;
use App\Domain\Scheduling\Models\Station;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('openingHours'))
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('kind')
                    ->label('Type')
                    ->formatStateUsing(fn (StationKind $state) => $state->label()),
                TextColumn::make('hours')
                    ->label('Working hours')
                    ->state(fn (Station $record) => $record->openingHours->map->summary()->all())
                    ->listWithLineBreaks(),
                TextColumn::make('travel_buffer_min')
                    ->label('Gap')
                    ->suffix(' min'),
                IconColumn::make('is_active')
                    ->label('Taking bookings')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
