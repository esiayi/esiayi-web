<?php

namespace App\Filament\Support;

use Filament\Forms\Components\TextInput;

/** Pounds in the form, whole pence in the database. */
final class Money
{
    public static function input(string $name, string $label = 'Price'): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('£')
            ->numeric()
            ->minValue(0.01)
            ->maxValue(10000)
            ->step(0.01)
            ->required()
            ->formatStateUsing(fn ($state) => $state === null ? null : number_format($state / 100, 2, '.', ''))
            ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100));
    }

    public static function format(?int $pence): string
    {
        return $pence === null ? '' : '£'.number_format($pence / 100, 2);
    }
}
