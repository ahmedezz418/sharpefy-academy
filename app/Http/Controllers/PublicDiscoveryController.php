<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Support\PublicSite;

class PublicDiscoveryController extends Controller
{
    public function sitemap()
    {
        $paths = array_values(array_diff(PublicSite::PAGES, ['contact', 'placement', 'verify']));
        $paths = array_map(fn ($p) => $p === 'home' ? '' : $p, $paths);
        $paths[] = 'categories';
        foreach (app(\App\Services\PublicDiscoveryData::class)->activeCategories() as $category) $paths[] = 'categories/'.$category->slug;
        foreach (PublicSite::programs()->orderBy('id')->cursor() as $program) {
            $paths[] = 'programs/'.$program->slug;
        }

        return response()->view('public.sitemap', ['paths' => $paths, 'locales' => app(\App\Services\SiteSettings::class)->publicData()['languages']])->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots()
    {
        $index = app()->environment('production') && config('public-site.copy_approved');
        $allows = '';
        foreach (app(\App\Services\SiteSettings::class)->publicData()['languages'] as $locale) $allows .= 'Allow: /'.$locale."$\nAllow: /".$locale."/\n";
        $body = "User-agent: *\n".($index ? $allows."Disallow: /\n" : "Disallow: /\n");

        return response($body.'Sitemap: '.rtrim(config('app.url'), '/')."/sitemap.xml\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }

    public function manifest()
    {
        $locale = app()->getLocale();
        $name = app(\App\Services\SiteSettings::class)->publicData()['name'] ?? __('public.brand');

        return response()->json(['id' => '/', 'name' => $name, 'short_name' => $name, 'lang' => $locale, 'dir' => $locale === 'ar' ? 'rtl' : 'ltr', 'start_url' => '/'.$locale, 'scope' => '/', 'display' => 'standalone', 'background_color' => '#F5F3EE', 'theme_color' => '#143545', 'icons' => [
            ['src' => '/icons/app-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/icons/app-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
        ]])->header('Content-Type', 'application/manifest+json');
    }

    public function offline()
    {
        return response()->view('public.offline', ['title' => __('public.offline'), 'description' => __('public.offline_hint'), 'publicPath' => 'offline', 'noindex' => true])->header('Cache-Control', 'no-store');
    }
}
