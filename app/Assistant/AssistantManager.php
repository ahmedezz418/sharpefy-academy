<?php

namespace App\Assistant;

class AssistantManager
{
    public function available(): bool
    {
        $settings = config('assistant.providers.'.config('assistant.provider'));
        if (! config('assistant.enabled') || ! $settings || ! $settings['enabled'] || config('assistant.monthly_cap_cents') < 1) {
            return false;
        }
        if ($settings['local_only']) {
            return app()->environment(['local', 'testing']);
        }

        return config('assistant.real_providers_approved') && filled($settings['key']) && filled($settings['model'])
            && is_int($settings['request_cost_bound_cents']) && $settings['request_cost_bound_cents'] > 0
            && $settings['request_cost_bound_cents'] <= config('assistant.request_reservation_cents');
    }

    public function driver(): AssistantProvider
    {
        abort_unless($this->available(), 503, __('redesign.assistant_off'));
        $provider = config('assistant.providers.'.config('assistant.provider'));
        $driver = app($provider['class']);
        if (! $driver instanceof AssistantProvider) {
            throw new \LogicException('Invalid assistant provider.');
        }

        return $driver;
    }
}
