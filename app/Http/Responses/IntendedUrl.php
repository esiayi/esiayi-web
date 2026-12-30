<?php

namespace App\Http\Responses;

/**
 * The customer site, the detailer portal and the admin panel share one session, so a page someone was
 * sent away from in one area must not become where they land after signing in to another.
 */
final class IntendedUrl
{
    private const PANEL_PREFIXES = ['/admin', '/partner'];

    /** The remembered URL if it lives under $prefix (or outside every panel when null), else $fallback. */
    public static function pull(?string $prefix, string $fallback): string
    {
        $intended = session()->pull('url.intended');
        $path = $intended ? (parse_url($intended, PHP_URL_PATH) ?: '/') : null;

        if ($path === null) {
            return $fallback;
        }

        $inPanel = collect(self::PANEL_PREFIXES)->first(fn ($p) => $path === $p || str_starts_with($path, $p.'/'));

        return $inPanel === $prefix ? $intended : $fallback;
    }
}
