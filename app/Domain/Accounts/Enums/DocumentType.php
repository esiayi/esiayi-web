<?php

namespace App\Domain\Accounts\Enums;

enum DocumentType: string
{
    case PublicLiabilityInsurance = 'public_liability_insurance';
    case TradeCertificate = 'trade_certificate';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::PublicLiabilityInsurance => 'Public liability insurance',
            self::TradeCertificate => 'Trade certificate',
            self::Other => 'Other',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $t) => [$t->value => $t->label()])->all();
    }
}
