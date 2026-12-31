<?php

namespace App\Filament\Resources\Reviews;

use App\Domain\Reviews\Models\Review;
use App\Filament\Concerns\SentenceCaseLabels;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class ReviewResource extends Resource
{
    use SentenceCaseLabels;

    protected static ?string $model = Review::class;

    protected static string|UnitEnum|null $navigationGroup = 'Marketplace';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static ?int $navigationSort = 4;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['business', 'customer', 'booking']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Posted')->date('j M Y')->sortable(),
                TextColumn::make('business.name')->label('Detailer')->searchable(),
                TextColumn::make('rating')->sortable(),
                TextColumn::make('comment')->wrap()->limit(160)->placeholder('No comment'),
                TextColumn::make('customer.name')->label('Customer'),
                IconColumn::make('hidden_at')->label('Shown')->boolean()->state(fn (Review $r) => $r->hidden_at === null),
            ])
            ->filters([
                TernaryFilter::make('hidden')->label('Hidden')->queries(
                    true: fn ($query) => $query->whereNotNull('hidden_at'),
                    false: fn ($query) => $query->whereNull('hidden_at'),
                ),
            ])
            ->recordActions([
                Action::make('hide')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Only for reviews that break the rules, like abuse or personal details. Bad reviews of real jobs stay up.')
                    ->visible(fn (Review $record) => $record->hidden_at === null)
                    ->action(fn (Review $record) => $record->update(['hidden_at' => now()])),
                Action::make('show')
                    ->icon(Heroicon::OutlinedEye)
                    ->visible(fn (Review $record) => $record->hidden_at !== null)
                    ->action(fn (Review $record) => $record->update(['hidden_at' => null])),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ListReviews::route('/')];
    }
}
