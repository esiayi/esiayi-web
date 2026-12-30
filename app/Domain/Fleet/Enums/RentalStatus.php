<?php

namespace App\Domain\Fleet\Enums;

enum RentalStatus: string
{
    case Reserved = 'reserved';
    case CheckedOut = 'checked_out';
    case Returned = 'returned';
    case Closed = 'closed';
    case DamageClaim = 'damage_claim';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Reserved => 'Reserved',
            self::CheckedOut => 'Out with customer',
            self::Returned => 'Returned',
            self::Closed => 'Closed',
            self::DamageClaim => 'Damage charged',
            self::Cancelled => 'Cancelled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Reserved => 'info',
            self::CheckedOut => 'warning',
            self::DamageClaim => 'danger',
            self::Closed => 'success',
            default => 'gray',
        };
    }

    public function canBecome(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Reserved => [self::CheckedOut, self::Cancelled],
            self::CheckedOut => [self::Returned],
            self::Returned => [self::Closed, self::DamageClaim],
            self::DamageClaim => [self::Closed],
            self::Closed, self::Cancelled => [],
        }, true);
    }

    /** @return list<self> Matches the rentals_no_double_hire constraint. */
    public static function blocking(): array
    {
        return [self::Reserved, self::CheckedOut];
    }
}
