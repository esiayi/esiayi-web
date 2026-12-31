<?php

namespace App\Filament\Partner\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Today';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSun;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Sun;

    public function getTitle(): string|Htmlable
    {
        return 'Today';
    }

    /** The greeting card carries the page title. */
    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getColumns(): int|array
    {
        return ['md' => 2, 'lg' => 3];
    }
}
