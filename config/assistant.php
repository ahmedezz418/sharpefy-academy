<?php

use App\Assistant\ClaudeProvider;
use App\Assistant\FakeProvider;
use App\Assistant\GeminiProvider;
use App\Assistant\OpenAIProvider;

return [
    'enabled' => (bool) env('ASSISTANT_ENABLED', false),
    'provider' => env('ASSISTANT_PROVIDER', 'fake'),
    'real_providers_approved' => (bool) env('ASSISTANT_REAL_PROVIDERS_APPROVED', false),
    'consent_version' => 'draft-008-v1',
    'monthly_cap_cents' => (int) env('ASSISTANT_MONTHLY_CAP_CENTS', 0),
    // Conservative prepaid reservation, never accept a provider response over this configured bound.
    'request_reservation_cents' => (int) env('ASSISTANT_REQUEST_RESERVATION_CENTS', 1),
    'providers' => [
        'fake' => ['class' => FakeProvider::class, 'enabled' => true, 'local_only' => true],
        // Model and a EUR worst-request cost bound for <=16k input bytes + 512 output tokens need owner review.
        'claude' => ['class' => ClaudeProvider::class, 'enabled' => false, 'local_only' => false, 'key' => env('ASSISTANT_CLAUDE_KEY'), 'model' => env('ASSISTANT_CLAUDE_MODEL'), 'request_cost_bound_cents' => null],
        'openai' => ['class' => OpenAIProvider::class, 'enabled' => false, 'local_only' => false, 'key' => env('ASSISTANT_OPENAI_KEY'), 'model' => env('ASSISTANT_OPENAI_MODEL'), 'request_cost_bound_cents' => null],
        'gemini' => ['class' => GeminiProvider::class, 'enabled' => false, 'local_only' => false, 'key' => env('ASSISTANT_GEMINI_KEY'), 'model' => env('ASSISTANT_GEMINI_MODEL'), 'request_cost_bound_cents' => null],
    ],
];
