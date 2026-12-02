<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(self), geolocation=(), payment=()');
        // Only the byte-exact synchronous theme bootstrap may execute inline, even in cached HTML.
        $themeHash = \App\Support\Theme::scriptHash();
        $policy = "default-src 'self'; script-src 'self' '$themeHash'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; media-src 'self' blob:; worker-src 'self'; manifest-src 'self'; frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://iframe.mediadelivery.net; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";
        $response->headers->set(config('security.csp_enforce') ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only', $policy);
        if (config('security.hsts') && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        if ($request->user() || $request->is('user/*', 'two-factor-challenge')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
