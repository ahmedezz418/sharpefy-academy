<?php

namespace App\Geocoding;

class BundledGeocoder implements Geocoder
{
    public function search(string $query, ?string $country = null): array
    {
        return collect(config('cities'))->filter(fn ($c) => (! $country || $c['country'] === $country) &&
            ($query === '' || str_contains(mb_strtolower(implode(' ', $c['names'])), mb_strtolower($query))))->take(50)->values()->all();
    }
    public function city(string $id): ?array { return collect(config('cities'))->firstWhere('id', $id); }
}
