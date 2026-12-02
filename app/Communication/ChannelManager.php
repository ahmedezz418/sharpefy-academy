<?php

namespace App\Communication;

use InvalidArgumentException;

class ChannelManager
{
    public function enabled(string $key): bool
    {
        return (bool) config('communication.channels.'.$key.'.enabled', false);
    }

    public function get(string $key): MessageChannel
    {
        $class = config('communication.channels.'.$key.'.class');
        if (! $class) {
            throw new InvalidArgumentException('Unknown notification channel');
        }

        return app($class);
    }
}
