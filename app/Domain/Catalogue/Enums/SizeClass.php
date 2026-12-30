<?php

namespace App\Domain\Catalogue\Enums;

enum SizeClass: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';
    case ExtraLarge = 'extra_large';
    case Van = 'van';

    public function label(): string
    {
        return match ($this) {
            self::Small => 'Small',
            self::Medium => 'Medium',
            self::Large => 'Large',
            self::ExtraLarge => 'Extra large',
            self::Van => 'Van',
        };
    }

    public function examples(): string
    {
        return match ($this) {
            self::Small => 'Fiesta, Polo, Corsa',
            self::Medium => 'Golf, Focus, 3 Series',
            self::Large => '5 Series, Qashqai, Octavia estate',
            self::ExtraLarge => 'Range Rover, X5, people carriers',
            self::Van => 'Transit Custom, Vivaro',
        };
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }

    public static function guide(): string
    {
        return collect(self::cases())->map(fn (self $s) => "{$s->label()}: {$s->examples()}")->join('. ').'.';
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => "{$s->label()} ({$s->examples()})"])->all();
    }
}
