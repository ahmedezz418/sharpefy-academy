<?php

use App\Translation\DeepLDrafter;

return ['enabled' => env('TRANSLATION_ENABLED', false), 'driver' => env('TRANSLATION_DRIVER', 'deepl'),
    'drivers' => ['deepl' => DeepLDrafter::class],
    'deepl' => ['key' => env('DEEPL_KEY'), 'endpoint' => env('DEEPL_ENDPOINT', 'https://api-free.deepl.com/v2/translate')]];
