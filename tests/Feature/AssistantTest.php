<?php

namespace Tests\Feature;

use App\Models\AssistantConversation;
use App\Services\AssistantService;
use App\Services\PrivacyService;
use App\Translation\TranslationDrafter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TeachingCase;

class AssistantTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['assistant.enabled' => true, 'assistant.monthly_cap_cents' => 100]);
    }

    private function consent($user): void
    {
        $this->actingAs($user)->putJson('/assistant/consent', ['accepted' => true, 'version' => config('assistant.consent_version')])->assertOk();
    }

    public function test_off_states_consent_version_and_child_impersonation_guards(): void
    {
        $this->actingAs($this->student)->postJson('/assistant/stream', ['tool' => 'explain_screen'])->assertForbidden();
        $this->putJson('/assistant/consent', ['accepted' => true, 'version' => 'old'])->assertUnprocessable();
        $this->consent($this->student);
        foreach (['claude', 'openai', 'gemini'] as $provider) {
            config(['assistant.provider' => $provider]);
            $this->postJson('/assistant/stream', ['tool' => 'explain_screen'])->assertStatus(503);
        }
        config(['assistant.provider' => 'fake', 'assistant.enabled' => false]);
        $this->postJson('/assistant/stream', ['tool' => 'explain_screen'])->assertStatus(503);
        $child = $this->account('student', ['guardian_id' => $this->account('guardian')->id]);
        $this->actingAs($child)->getJson('/assistant')->assertForbidden();
        $this->actingAs($this->student)->withSession(['impersonator_id' => 123])->getJson('/assistant')->assertForbidden();
        $this->assertDatabaseCount('assistant_budgets', 0);
        Http::assertNothingSent();
    }

    public function test_fake_sse_is_private_redacted_owned_encrypted_and_audited_without_prompt(): void
    {
        $user = $this->account('admin', ['name' => 'Private Person', 'email' => 'person@example.test']);
        $this->consent($user);
        $response = $this->postJson('/assistant/stream', ['tool' => 'draft_description', 'text' => 'Private Person person@example.test +201234567890 course draft'])->assertOk()->assertHeader('Content-Type', 'text/event-stream; charset=UTF-8');
        $output = $response->streamedContent();
        $this->assertStringContainsString('event: delta', $output);
        $this->assertStringContainsString('event: done', $output);
        foreach (['Private Person', 'person@example.test', '+201234567890', 'SECRET-ANSWER-KEY'] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
        $conversation = AssistantConversation::firstOrFail();
        $raw = DB::table('assistant_conversations')->value('turns');
        $this->assertStringNotContainsString('course draft', $raw);
        $this->assertStringContainsString('course draft', $conversation->turns[0]['input']);
        $this->getJson('/assistant/conversations/'.$conversation->id)->assertOk()->assertDontSee('person@example.test');
        $this->actingAs($this->account('admin'))->getJson('/assistant/conversations/'.$conversation->id)->assertForbidden();
        $this->assertDatabaseHas('activity_log', ['event' => 'assistant.response']);
        $this->assertStringNotContainsString('course draft', DB::table('activity_log')->where('event', 'assistant.response')->value('properties'));
        Http::assertNothingSent();
    }

    public function test_read_only_tools_and_navigation_never_expose_staff_or_other_family_data(): void
    {
        $this->consent($this->student);
        $this->postJson('/assistant/stream', ['tool' => 'draft_description', 'text' => 'draft'])->assertForbidden();
        $this->postJson('/assistant/stream', ['tool' => 'explain_screen', 'context' => ['staff_notes' => 'secret']])->assertUnprocessable();
        $this->postJson('/assistant/stream', ['tool' => 'delete_user'])->assertUnprocessable();
        $response = $this->postJson('/assistant/stream', ['tool' => 'find_setting'])->assertOk();
        $text = $response->streamedContent();
        $this->assertStringNotContainsString('/admin', $text);
        $this->assertStringNotContainsString('SECRET-ANSWER-KEY', $text);
        $this->assertStringNotContainsString($this->teacher->email, $text);
        $this->putJson('/assistant/consent', ['accepted' => false, 'version' => config('assistant.consent_version')])->assertOk();
        $this->assertDatabaseCount('assistant_conversations', 0);
        $this->postJson('/assistant/stream', ['tool' => 'find_setting'])->assertForbidden();
    }

    public function test_cost_cap_is_shared_reserved_before_calls_and_resets_next_month(): void
    {
        config(['assistant.monthly_cap_cents' => 1]);
        $this->consent($this->student);
        $this->postJson('/assistant/stream', ['tool' => 'find_setting'])->assertOk();
        $this->consent($this->teacher);
        $this->postJson('/assistant/stream', ['tool' => 'find_setting'])->assertTooManyRequests();
        $this->assertDatabaseHas('assistant_budgets', ['month' => now()->format('Y-m'), 'reserved_cents' => 1]);
        $this->travel(32)->days();
        $this->postJson('/assistant/stream', ['tool' => 'find_setting'])->assertOk();
        $this->assertDatabaseCount('assistant_budgets', 2);
    }

    public function test_translation_uses_existing_drafter_with_redacted_text_and_needs_review(): void
    {
        config(['translation.enabled' => true]);
        $this->app->instance(TranslationDrafter::class, new class implements TranslationDrafter
        {
            public function draft(string $text, string $source, string $target): string
            {
                if (str_contains($text, '@')) {
                    throw new \RuntimeException('Unredacted email');
                }

                return 'DRAFT TRANSLATION '.$text;
            }
        });
        $this->consent($this->teacher);
        $result = app(AssistantService::class)->respond($this->teacher, ['tool' => 'translate_draft', 'text' => 'contact@example.test text', 'source_locale' => 'en', 'target_locale' => 'fr']);
        $this->assertTrue($result['needs_review']);
        $this->assertStringContainsString('DRAFT TRANSLATION', implode('', $result['chunks']));
        $this->assertDatabaseCount('translation_drafts', 0); // Never inserted into a public form/course.
        Http::assertNothingSent();
    }

    public function test_rate_limit_and_locale_tables_are_complete(): void
    {
        $this->consent($this->student);
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/assistant/stream', ['tool' => 'explain_screen'])->assertOk();
        }
        $this->postJson('/assistant/stream', ['tool' => 'explain_screen'])->assertTooManyRequests();
        $reference = require lang_path('ar/redesign.php');
        foreach (['ar', 'en', 'fr'] as $locale) {
            $keys = require lang_path($locale.'/redesign.php');
            $this->assertSame(array_keys($reference), array_keys($keys));
            foreach ($keys as $value) {
                $this->assertNotSame('', trim($value));
            }
        }
    }

    public function test_private_export_includes_only_the_subjects_redacted_conversations(): void
    {
        Queue::fake();
        Storage::fake('privacy');
        $owner = $this->account('admin');
        $other = $this->account('admin');
        $service = app(AssistantService::class);
        foreach ([[$owner, 'OWN-DRAFT'], [$other, 'OTHER-DRAFT']] as [$user, $text]) {
            $service->consent($user, true);
            $service->respond($user, ['tool' => 'draft_description', 'text' => $text]);
        }
        $privacy = app(PrivacyService::class);
        $record = $privacy->request($owner, $owner->id, 'export');
        $privacy->generate($record->id);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open(Storage::disk('privacy')->path($record->fresh()->path)));
        $json = $zip->getFromName('data.json');
        $zip->close();
        $this->assertStringContainsString('OWN-DRAFT', $json);
        $this->assertStringNotContainsString('OTHER-DRAFT', $json);
        $this->assertStringNotContainsString('SECRET-ANSWER-KEY', $json);
    }
}
