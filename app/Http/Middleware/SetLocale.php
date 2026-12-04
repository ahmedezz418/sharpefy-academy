<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = ['ar', 'en', 'fr'];

    public function handle(Request $request, Closure $next): Response
    {
        $enabled = app(\App\Services\SiteSettings::class)->publicData()['languages'];
        if (in_array($request->route('locale'), self::LOCALES, true)) {
            app()->setLocale($request->route('locale'));

            return $next($request);
        }

        $lang = $request->query('lang');
        if (in_array($lang, $enabled, true)) {
            $request->session()->put('locale', $lang);
            // An explicit choice wins over the stored one, and is remembered.
            if ($request->user() && $request->user()->locale !== $lang) {
                $request->user()->forceFill(['locale' => $lang])->save();
            }
        }

        $locale = $request->user()?->locale
            ?? $request->session()->get('locale')
            ?? config('app.locale');

        if (! in_array($locale, $enabled, true)) {
            $locale = in_array('fr', $enabled, true) ? 'fr' : $enabled[0];
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
