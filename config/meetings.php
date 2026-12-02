<?php

use App\Meetings\FakeProvider;
use App\Meetings\GoogleMeetProvider;
use App\Meetings\ZoomProvider;

return [
    'default' => env('MEETING_PROVIDER', 'fake'),
    'providers' => [
        'fake' => ['class' => FakeProvider::class, 'enabled' => env('MEETING_FAKE_ENABLED', true), 'secret' => env('MEETING_FAKE_SECRET')],
        'zoom' => ['class' => ZoomProvider::class, 'enabled' => env('ZOOM_ENABLED', false),
            'account_id' => env('ZOOM_ACCOUNT_ID'), 'client_id' => env('ZOOM_CLIENT_ID'), 'client_secret' => env('ZOOM_CLIENT_SECRET'),
            'host_id' => env('ZOOM_HOST_ID'), 'secret' => env('ZOOM_WEBHOOK_SECRET')],
        'google_meet' => ['class' => GoogleMeetProvider::class, 'enabled' => false],
    ],
];
