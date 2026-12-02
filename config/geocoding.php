<?php

return [
    'driver' => env('GEOCODER_DRIVER', 'bundled'),
    'drivers' => ['bundled' => App\Geocoding\BundledGeocoder::class, 'nominatim' => App\Geocoding\NominatimGeocoder::class],
    'nominatim_enabled' => (bool) env('NOMINATIM_ENABLED', false),
    'user_agent' => env('NOMINATIM_USER_AGENT', ''),
];
