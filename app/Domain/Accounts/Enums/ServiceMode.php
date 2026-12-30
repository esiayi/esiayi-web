<?php

namespace App\Domain\Accounts\Enums;

enum ServiceMode: string
{
    case Mobile = 'mobile';
    case Unit = 'unit';
    case Both = 'both';

    public function coversMobile(): bool
    {
        return $this !== self::Unit;
    }

    public function coversUnit(): bool
    {
        return $this !== self::Mobile;
    }

    /** Whether a business working this way can offer a service done the other way. */
    public function allows(self $serviceMode): bool
    {
        return match ($serviceMode) {
            self::Mobile => $this->coversMobile(),
            self::Unit => $this->coversUnit(),
            self::Both => $this === self::Both,
        };
    }

    /** @return array<string, string> */
    public static function optionsFor(self $businessMode): array
    {
        return collect(self::cases())
            ->filter(fn (self $m) => $businessMode->allows($m))
            ->mapWithKeys(fn (self $m) => [$m->value => $m->label()])
            ->all();
    }

    public function label(): string
    {
        return match ($this) {
            self::Mobile => "At the customer's address",
            self::Unit => 'At our unit',
            self::Both => 'Both',
        };
    }
}
