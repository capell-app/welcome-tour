<?php

declare(strict_types=1);

namespace Capell\WelcomeTour\Support;

/**
 * Tour routes are app-relative paths such as /admin. The tour widget compares a tour's route with
 * window.location.pathname, which also carries the base path the app is served under, for example
 * /versions/latest-full on the Demo. Prefix that base path so the widget starts the tour there too.
 */
final class WelcomeTourBrowserPath
{
    public static function for(string $path): string
    {
        $base = rtrim(request()->getBaseUrl(), '/');
        $path = '/' . ltrim($path, '/');

        return $base === '' ? $path : $base . ($path === '/' ? '' : $path);
    }
}
