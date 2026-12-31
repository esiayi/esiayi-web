<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/** Small pieces of markup the portals reuse: number plates and initials avatars. */
final class Ui
{
    private const AVATAR_COLOURS = ['#0a84d6', '#6d28d9', '#be185d', '#c2410c', '#047857', '#0e7490', '#4338ca', '#a16207'];

    /** "AB12CDE" becomes "AB12 CDE"; older or private plates are left as typed. */
    public static function formatPlate(?string $registration): string
    {
        $plate = strtoupper(preg_replace('/\s+/', '', (string) $registration));

        return preg_match('/^[A-Z]{2}\d{2}[A-Z]{3}$/', $plate) ? substr($plate, 0, 4).' '.substr($plate, 4) : $plate;
    }

    public static function plate(?string $registration, bool $large = false): HtmlString
    {
        if (blank($registration)) {
            return new HtmlString('');
        }

        return new HtmlString(sprintf(
            '<span class="esy-plate%s" title="Registration"><span>%s</span></span>',
            $large ? ' esy-plate-lg' : '',
            e(self::formatPlate($registration)),
        ));
    }

    public static function initials(?string $name): string
    {
        $words = collect(preg_split('/\s+/', trim((string) $name)))
            ->map(fn (string $word) => preg_replace('/^[^\p{L}\p{N}]+/u', '', $word))
            ->filter();

        $letters = $words->count() > 1 ? mb_substr($words->first(), 0, 1).mb_substr($words->last(), 0, 1) : mb_substr($words->first() ?? '?', 0, 2);

        return mb_strtoupper($letters);
    }

    public static function avatarColour(?string $name): string
    {
        return self::AVATAR_COLOURS[crc32(mb_strtolower(trim((string) $name))) % count(self::AVATAR_COLOURS)];
    }

    public static function avatar(?string $name, int $size = 28): HtmlString
    {
        return new HtmlString(sprintf(
            '<span class="esy-avatar" style="width:%1$dpx;height:%1$dpx;font-size:%2$.2fpx;background:%3$s" aria-hidden="true">%4$s</span>',
            $size,
            $size * 0.38,
            self::avatarColour($name),
            e(self::initials($name)),
        ));
    }

    /** The same avatar as an image URL, so no name is sent to an outside avatar service. */
    public static function avatarDataUri(?string $name): string
    {
        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64"><rect width="64" height="64" fill="%s"/><text x="50%%" y="50%%" dy=".35em" text-anchor="middle" fill="#fff" font-family="Inter,ui-sans-serif,system-ui,sans-serif" font-size="25" font-weight="600">%s</text></svg>',
            self::avatarColour($name),
            e(self::initials($name)),
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * A small trend line with a soft fill, drawn on the server.
     *
     * @param  array<int, int|float>  $values
     */
    public static function sparkline(array $values, string $colour = '#0a84d6', int $width = 120, int $height = 36): HtmlString
    {
        $values = array_values($values);
        $count = count($values);

        if ($count < 2) {
            return new HtmlString('');
        }

        $max = max($values) ?: 1;
        $min = min(0, min($values));
        $range = ($max - $min) ?: 1;
        $points = [];

        foreach ($values as $i => $value) {
            $x = round($i / ($count - 1) * $width, 2);
            $y = round($height - 2 - (($value - $min) / $range) * ($height - 6), 2);
            $points[] = [$x, $y];
        }

        $line = 'M'.collect($points)->map(fn ($p) => $p[0].' '.$p[1])->join(' L');
        $area = $line." L{$width} {$height} L0 {$height} Z";
        $id = 'spark'.substr(md5($line.$colour), 0, 8);

        return new HtmlString(<<<SVG
            <svg viewBox="0 0 {$width} {$height}" preserveAspectRatio="none" aria-hidden="true" style="overflow:visible;width:100%;height:{$height}px;display:block">
                <defs><linearGradient id="{$id}" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="{$colour}" stop-opacity=".22"/><stop offset="1" stop-color="{$colour}" stop-opacity="0"/></linearGradient></defs>
                <path d="{$area}" fill="url(#{$id})"/>
                <path d="{$line}" fill="none" stroke="{$colour}" stroke-width="1.75" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"/>
            </svg>
            SVG);
    }
}
