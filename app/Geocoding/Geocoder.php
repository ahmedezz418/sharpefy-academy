<?php

namespace App\Geocoding;

interface Geocoder
{
    public function search(string $query, ?string $country = null): array;
    public function city(string $id): ?array;
}
