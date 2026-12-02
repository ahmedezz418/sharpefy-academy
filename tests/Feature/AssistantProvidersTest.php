<?php

namespace Tests\Feature;

use App\Assistant\AssistantManager;
use App\Services\AssistantService;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TeachingCase;

class AssistantProvidersTest extends TeachingCase
{
    private const PAYLOADS = [
        'openai' => ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => 'Reviewed draft']]]]],
        'claude' => ['stop_reason' => 'end_turn', 'content' => [['type' => 'text', 'text' => 'Reviewed draft']]],
        'gemini' => ['candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [['text' => 'Reviewed draft']]]]]],
    ];

    private function configure(string $name): void
    {
        config(['assistant.enabled' => true, 'assistant.provider' => $name, 'assistant.real_providers_approved' => true, 'assistant.monthly_cap_cents' => 100,
            'assistant.providers.'.$name.'.enabled' => true, 'assistant.providers.'.$name.'.key' => 'TEST_ONLY_FAKE_KEY',
            'assistant.providers.'.$name.'.model' => 'test-model', 'assistant.providers.'.$name.'.request_cost_bound_cents' => 1]);
    }

    public function test_each_disabled_vendor_has_a_bounded_text_only_http_contract_using_fakes(): void
    {
        Http::preventStrayRequests();
        foreach (self::PAYLOADS as $name => $payload) {
            $this->configure($name);
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['*' => Http::response($payload)]);
            $driver = app(AssistantManager::class)->driver();
            $this->assertSame(['Reviewed draft'], iterator_to_array($driver->stream(['tool' => 'draft_description', 'result' => 'Safe draft', 'locale' => 'en', 'forbidden_context' => 'PRIVATE'])));
            Http::assertSent(function (Request $request) use ($name) {
                $data = $request->data();
                $body = json_encode($data);
                $this->assertStringNotContainsString('PRIVATE', $body);
                $this->assertStringNotContainsString('TEST_ONLY_FAKE_KEY', $body);
                $this->assertSame('POST', $request->method());
                $this->assertSame('test-model', $data['model'] ?? 'test-model');
                if ($name === 'openai') {
                    $this->assertFalse($data['store']);
                    $this->assertSame(512, $data['max_output_tokens']);
                    $this->assertSame([], $data['tools']);
                    $this->assertTrue($request->hasHeader('Authorization', 'Bearer TEST_ONLY_FAKE_KEY'));
                } elseif ($name === 'claude') {
                    $this->assertSame(512, $data['max_tokens']);
                    $this->assertTrue($request->hasHeader('x-api-key', 'TEST_ONLY_FAKE_KEY'));
                } else {
                    $this->assertSame(512, $data['generationConfig']['maxOutputTokens']);
                    $this->assertTrue($request->hasHeader('x-goog-api-key', 'TEST_ONLY_FAKE_KEY'));
                    $this->assertStringNotContainsString('key=', $request->url());
                }

                return true;
            });
        }
    }

    public function test_registry_refuses_real_credentials_without_explicit_enablement_approval_and_cost_bound(): void
    {
        Http::preventStrayRequests();
        Http::fake();
        $this->configure('openai');
        foreach ([['assistant.real_providers_approved', false], ['assistant.providers.openai.enabled', false],
            ['assistant.providers.openai.request_cost_bound_cents', null], ['assistant.providers.openai.key', null],
            ['assistant.providers.openai.model', null], ['assistant.providers.openai.request_cost_bound_cents', 2]] as [$key, $value]) {
            $this->configure('openai');
            config([$key => $value]);
            $this->assertFalse(app(AssistantManager::class)->available());
        }
        Http::assertNothingSent();
    }

    public function test_invalid_http_responses_and_provider_tool_calls_do_not_become_assistant_text_or_leak_error_bodies(): void
    {
        Http::preventStrayRequests();
        $this->configure('openai');
        foreach ([[401, ['error' => 'PRIVATE-KEY-ERROR']], [200, ['status' => 'completed', 'output' => [['type' => 'function_call', 'name' => 'delete_user']]]],
            [200, ['status' => 'incomplete']], [200, ['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => str_repeat('x', 8100)]]]]]]] as [$status, $payload]) {
            Http::swap(new Factory);
            Http::preventStrayRequests();
            Http::fake(['*' => Http::response($payload, $status)]);
            try {
                iterator_to_array(app(AssistantManager::class)->driver()->stream(['tool' => 'draft_description', 'result' => 'Safe draft', 'locale' => 'en']));
                $this->fail('Unsafe provider output accepted');
            } catch (\RuntimeException $e) {
                $this->assertStringNotContainsString('PRIVATE-KEY-ERROR', $e->getMessage());
                $this->assertNull($e->getPrevious());
            }
        }
    }

    public function test_real_adapter_still_passes_through_consent_redaction_reservation_and_review_using_fake_http(): void
    {
        Http::preventStrayRequests();
        $this->configure('openai');
        Http::fake(['api.openai.com/*' => Http::response(self::PAYLOADS['openai'])]);
        $service = app(AssistantService::class);
        $service->consent($this->teacher, true);
        $result = $service->respond($this->teacher, ['tool' => 'draft_description', 'text' => 'contact@example.test course draft']);
        $this->assertTrue($result['needs_review']);
        $this->assertDatabaseHas('assistant_budgets', ['month' => now()->format('Y-m'), 'reserved_cents' => 1]);
        Http::assertSent(fn (Request $r) => ! str_contains(json_encode($r->data()), 'contact@example.test'));
        $this->assertSame(['Reviewed draft'], $result['chunks']);
    }
}
