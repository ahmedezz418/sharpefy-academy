<?php

namespace App\Geocoding;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

// Optional city-only search. Never accepts an address or raw client coordinates.
class NominatimGeocoder implements Geocoder
{
    public function search(string $query, ?string $country = null): array
    {
        abort_unless(config('geocoding.nominatim_enabled') && filled(config('geocoding.user_agent')), 503);
        if (mb_strlen($query) < 2) return [];
        $key = 'geocoder:'.hash('sha256', $query.'|'.$country);
        return Cache::remember($key, 86400, function () use ($query, $country) {
            // At most one uncached external request per second on this installation.
            abort_unless(Cache::add('geocoder:rate', true, 1), 429);
            $rows = Http::withHeaders(['User-Agent' => config('geocoding.user_agent')])->withoutRedirecting()->timeout(5)->get('https://nominatim.openstreetmap.org/search',
                array_filter(['city' => $query, 'countrycodes' => $country ? strtolower($country) : null, 'format' => 'jsonv2', 'addressdetails' => 1, 'limit' => 10]))->throw()->json();
            return collect($rows)->filter(fn ($r) => in_array($r['addresstype'] ?? '', ['city', 'town', 'village']) && isset($r['address']['country_code'], $r['lat'], $r['lon']))->map(function ($r) {
                $id = 'osm-'.($r['osm_type'] ?? '').'-'.($r['osm_id'] ?? '');
                $city = ['id' => $id, 'country' => strtoupper($r['address']['country_code']), 'names' => array_fill_keys(['ar', 'en', 'fr'], $r['name'] ?? ''), 'lat' => round((float) $r['lat'], 2), 'lng' => round((float) $r['lon'], 2)];
                Cache::put('geocoder:city:'.$id, $city, 86400);
                return $city;
            })->all();
        });
    }
    public function city(string $id): ?array
    {
        abort_unless(config('geocoding.nominatim_enabled') && filled(config('geocoding.user_agent')), 503);
        return app(BundledGeocoder::class)->city($id) ?? Cache::get('geocoder:city:'.$id);
    }
}
