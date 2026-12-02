<?php

namespace Tests\Feature;

use App\Jobs\DraftTranslation;
use App\Models\FormDefinition;
use App\Models\TranslationDraft;
use App\Services\TranslationService;
use App\Translation\DeepLDrafter;
use App\Translation\TranslationDrafter;
use Database\Seeders\FormSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TeachingCase;

class TranslationDraftTest extends TeachingCase
{
    public function test_drafts_require_explicit_human_review_and_cannot_overwrite_existing_language(): void
    {
        Queue::fake();
        $this->seed(FormSeeder::class);
        $f = FormDefinition::first();
        $titles = $f->titles;
        $titles['fr'] = '';
        $f->update(['titles' => $titles]);
        $this->app->bind(TranslationDrafter::class, fn () => new class implements TranslationDrafter
        {
            public function draft(string $text, string $source, string $target): string
            {
                return 'DRAFT-ONLY';
            }
        });
        config(['translation.enabled' => true]);
        $a = $this->account('admin');
        $this->actingAs($a)->post('/admin/translations', ['form_definition_id' => $f->id, 'path' => 'titles', 'source_locale' => 'ar', 'target_locale' => 'fr'])->assertSessionHasNoErrors();
        $d = TranslationDraft::firstOrFail();
        (new DraftTranslation($d->id))->handle(app(TranslationService::class));
        $this->assertSame('needs_review', $d->fresh()->status);
        $this->assertSame('', $f->fresh()->titles['fr']);
        $this->post('/admin/translations/'.$d->id.'/approve', ['text' => 'Reviewed French'])->assertSessionHasNoErrors();
        $this->assertSame('Reviewed French', $f->fresh()->titles['fr']);
        $this->assertSame('approved', $d->fresh()->status);
        $this->post('/admin/translations', ['form_definition_id' => $f->id, 'path' => 'titles', 'source_locale' => 'ar', 'target_locale' => 'fr'])->assertSessionHasErrors('target_locale');
    }

    public function test_deepl_driver_uses_fake_http_and_stale_review_is_rejected(): void
    {
        Queue::fake();
        Http::preventStrayRequests();
        config(['translation.enabled' => true, 'translation.deepl.key' => 'fake-key']);
        Http::fake(['api-free.deepl.com/*' => Http::response(['translations' => [['text' => 'French draft']]])]);
        $this->assertSame('French draft', app(DeepLDrafter::class)->draft('Source', 'en', 'fr'));
        Http::assertSent(fn ($r) => $r['source_lang'] === 'EN' && $r['target_lang'] === 'FR' && $r['text'] === ['Source']);
        $this->seed(FormSeeder::class);
        $f = FormDefinition::first();
        $titles = $f->titles;
        $titles['fr'] = '';
        $f->update(['titles' => $titles]);
        $a = $this->account('admin');
        $this->actingAs($a)->post('/admin/translations', ['form_definition_id' => $f->id, 'path' => 'titles', 'source_locale' => 'ar', 'target_locale' => 'fr'])->assertSessionHasNoErrors();
        $d = TranslationDraft::firstOrFail();
        (new DraftTranslation($d->id))->handle(app(TranslationService::class));
        $f->forceFill(['revision' => $f->revision + 1])->save();
        $this->post('/admin/translations/'.$d->id.'/approve', ['text' => 'Reviewed'])->assertSessionHasErrors('translation');
        $this->assertSame('', $f->fresh()->titles['fr']);
        $this->assertSame('needs_review', $d->fresh()->status);
    }

    public function test_disabled_translation_and_stale_review_do_not_publish(): void
    {
        Queue::fake();
        Http::preventStrayRequests();
        $this->seed(FormSeeder::class);
        $f = FormDefinition::first();
        $a = $this->account('admin');
        $this->actingAs($a)->post('/admin/translations', ['form_definition_id' => $f->id, 'path' => 'titles', 'source_locale' => 'ar', 'target_locale' => 'fr'])->assertSessionHasErrors('translation');
        $this->actingAs($this->student)->get('/admin/translations')->assertForbidden();
    }
}
