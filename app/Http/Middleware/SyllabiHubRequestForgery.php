<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Sequence 03, contract 5.15 (`D-42`, `OPEN-029`).
 *
 * FRRS and SyllabiHub share the `localhost` cookie host even though they run on
 * different ports, so the framework default `XSRF-TOKEN` is owned by whichever
 * application responds last and can be expired by the other application's
 * logout. This subclass keeps the complete framework verification behaviour
 * (session-token comparison, encrypted `X-XSRF-TOKEN` handling, `_token`
 * handling, timing-safe comparison) and only changes the readable token cookie
 * name to a SyllabiHub-owned value.
 */
class SyllabiHubRequestForgery extends PreventRequestForgery
{
    /**
     * The app-owned CSRF cookie name.
     *
     * This name must never be used by FRRS. It is intentionally different from
     * the framework default `XSRF-TOKEN` that FRRS continues to use.
     */
    public const COOKIE_NAME = 'SYLLABIHUB_XSRF';

    /**
     * Create the app-owned CSRF cookie.
     *
     * Kept byte-for-byte equivalent to the framework implementation except for
     * the cookie name, so the cookie attributes, lifetime and encryption
     * behaviour remain the framework defaults.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  array  $config
     * @return \Symfony\Component\HttpFoundation\Cookie
     */
    protected function newCookie($request, $config)
    {
        return new Cookie(
            self::COOKIE_NAME,
            $request->session()->token(),
            $this->availableAt(60 * $config['lifetime']),
            $config['path'],
            $config['domain'],
            $config['secure'],
            false,
            false,
            $config['same_site'] ?? null,
            $config['partitioned'] ?? false
        );
    }
}
