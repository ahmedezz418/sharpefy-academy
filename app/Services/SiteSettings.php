<?php

namespace App\Services;

use App\Models\{Setting, User};
use App\Support\PublicPageCache;
use Illuminate\Support\Facades\{Cache, DB, Gate, Validator};
use Illuminate\Validation\Rule;

class SiteSettings
{
    public const REGISTRY = [
        'name' => 'localized', 'logo' => 'asset', 'favicon' => 'asset', 'contact_email' => 'email', 'contact_phone' => 'text',
        'contact_address' => 'localized', 'social_links' => 'links', 'footer' => 'localized', 'seo_title' => 'localized', 'seo_description' => 'localized', 'languages' => 'languages',
    ];

    public function all(): array
    {
        return Cache::remember('platform:settings', 300, fn () => Setting::whereIn('key', array_keys(self::REGISTRY))->pluck('value', 'key')->all());
    }

    public function publicData(?string $locale = null): array
    {
        $locale ??= app()->getLocale(); $data = $this->all();
        foreach (self::REGISTRY as $key => $type) if ($type === 'localized' && isset($data[$key])) $data[$key] = $data[$key][$locale] ?? null;
        $data['languages'] ??= ['ar', 'en', 'fr'];
        $data['currency'] = 'EUR';
        return $data;
    }

    public function save(User $u, array $values): array
    {
        Gate::forUser($u)->authorize('update', Setting::class);
        Validator::make(['values' => $values], ['values' => ['required', 'array:'.implode(',', array_keys(self::REGISTRY))]])->validate();
        foreach ($values as $key => $value) {
            $rules = match (self::REGISTRY[$key]) {
                'localized' => ['value' => ['nullable', 'array:ar,en,fr'], 'value.*' => ['nullable', 'string', 'max:2000']],
                'email' => ['value' => ['nullable', 'email:rfc', 'max:255']],
                'asset' => ['value' => ['nullable', 'string', 'regex:~^/(?:brand|icons)/[a-zA-Z0-9_-]+\.(?:png|jpg|jpeg|webp|ico)$~']],
                'languages' => ['value' => ['required', 'array', 'min:1', 'max:3'], 'value.*' => ['required', 'distinct', Rule::in(['ar', 'en', 'fr'])]],
                'links' => ['value' => ['nullable', 'array:facebook,instagram,youtube,telegram,linkedin'], 'value.*' => ['nullable', 'url:https', 'max:500']],
                default => ['value' => ['nullable', 'string', 'max:255']],
            };
            Validator::make(['value' => $value], $rules)->validate();
            if ($key === 'languages' && ! in_array('ar', $value, true)) Validator::make([], ['languages' => ['required']])->validate();
        }
        DB::transaction(function () use ($u, $values) {
            foreach ($values as $key => $value) Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            activity('settings')->causedBy($u)->withProperties(['keys' => array_keys($values)])->event('settings.saved')->log('settings.saved');
            Cache::forget('platform:settings');
            DB::afterCommit(fn () => Cache::forget('platform:settings'));
            PublicPageCache::invalidate();
        });
        return $this->all();
    }
}
