<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PublicLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');
        abort_unless(in_array($locale, SetLocale::LOCALES, true), 404);
        abort_unless(in_array($locale, app(\App\Services\SiteSettings::class)->publicData()['languages'], true), 404);
        app()->setLocale($locale);

        // The prefix is the only source of public-page language; never mutate an account.
        return $next($request);
    }
}
