<?php

namespace App\Meetings;

class MeetingManager
{
    public function driver(?string $name = null): MeetingProvider
    {
        $name ??= config('meetings.default');
        $config = config('meetings.providers.'.$name);
        abort_unless($config && $config['enabled'], 503);

        return new $config['class']($config);
    }
}
