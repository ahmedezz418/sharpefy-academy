<?php

namespace App\Http\Middleware;

use App\Support\PublicPageCache;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class CachePublicPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $eligible = $request->isMethod('GET') && ! $request->expectsJson() && ! $request->user() && ! $request->query() && ! $request->session()->has('errors') && ! $request->session()->has('_old_input') && ! $request->header('X-Inertia') && config('public-site.cache_seconds') > 0;
        if (! $eligible) {
            return $next($request)->header('Cache-Control', 'private, no-store')->header('X-Public-Cache', 'BYPASS');
        }
        // Pass counters appear in HTML only; keep catalogue data cache queries bounded.
        $reserved = \App\Models\Invoice::where('membership_key', 'pass_a_vie')->whereIn('status', ['open', 'paid'])->count();
        $key = PublicPageCache::key($request->path()).':lifetime-'.$reserved;
        if ($html = Cache::get($key)) {
            return response($html)->header('Cache-Control', 'private, no-cache')->header('X-Public-Cache', 'HIT');
        }
        $response = $next($request);
        // Only HTML body is cached; never cookies, tokens, headers or redirects.
        if ($response->isOk() && str_contains($response->headers->get('Content-Type', ''), 'text/html')) {
            Cache::put($key, $response->getContent(), (int) config('public-site.cache_seconds'));
        }

        return $response->header('Cache-Control', 'private, no-cache')->header('X-Public-Cache', 'MISS');
    }
}
