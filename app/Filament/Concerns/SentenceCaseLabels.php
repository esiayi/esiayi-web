<?php

namespace App\Filament\Concerns;

use Illuminate\Support\Str;

/** Filament title-cases every word ("Create Van Or Bay"); the rest of ESIAYI uses sentence case. */
trait SentenceCaseLabels
{
    public static function getTitleCaseModelLabel(): string
    {
        return static::getModelLabel();
    }

    public static function getTitleCasePluralModelLabel(): string
    {
        return Str::ucfirst(static::getPluralModelLabel());
    }
}
