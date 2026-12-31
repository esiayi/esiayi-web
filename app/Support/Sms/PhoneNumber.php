<?php

namespace App\Support\Sms;

/** UK mobile numbers in the form SMS providers expect. */
final class PhoneNumber
{
    /** "07700 900123", "+44 7700 900123" and "447700900123" become "+447700900123"; anything else, landlines included, is null. */
    public static function ukMobile(?string $number): ?string
    {
        $digits = preg_replace('/[^\d+]/', '', (string) $number);

        $national = match (true) {
            str_starts_with($digits, '+44') => substr($digits, 3),
            str_starts_with($digits, '0044') => substr($digits, 4),
            str_starts_with($digits, '44') && strlen($digits) === 12 => substr($digits, 2),
            str_starts_with($digits, '0') => substr($digits, 1),
            default => null,
        };

        // People often write "+44 (0)7700 900123".
        $national = $national !== null && str_starts_with($national, '07') ? substr($national, 1) : $national;

        return $national !== null && preg_match('/^7\d{9}$/', $national) ? '+44'.$national : null;
    }

    /** "+447700900123" becomes "+447700***123", for logs. */
    public static function mask(string $number): string
    {
        return strlen($number) > 6 ? substr($number, 0, 7).str_repeat('*', max(0, strlen($number) - 10)).substr($number, -3) : $number;
    }
}
