<?php

namespace Tests\Feature;

use App\Models\{ContentPage, HomeSection, Setting, Message};
use App\Services\{SiteSettings, SiteEditor, NotificationTemplates};
use App\Mail\PlatformMessage;
use Illuminate\Support\Facades\Cache;
use Tests\TeachingCase;

class PlatformEditorialTest extends TeachingCase
{
    private function text(string $s): array { return array_fill_keys(['ar','en','fr'], $s); }
    private function section(string $kind = 'hero', bool $enabled = true, bool $approved = true): array { return ['kind' => $kind, 'enabled' => $enabled, 'copy_approved' => $approved, 'content' => array_fill_keys(['ar','en','fr'], ['title' => 'Approved title', 'body' => 'Owner copy']), 'selection' => []]; }

    public function test_settings_are_typed_cached_and_public_props_have_no_private_data(): void
    {
        $this->actingAs($this->student)->getJson('/admin/settings')->assertForbidden();
        $this->actingAs($this->account('admin'))->putJson('/admin/settings', ['values' => ['name' => $this->text('Owner name'), 'contact_email' => 'owner@example.test', 'languages' => ['ar', 'en'], 'logo' => '/brand/logo.png']])->assertOk();
        $this->getJson('/en/data/site')->assertOk()->assertJsonPath('settings.name', 'Owner name')->assertJsonPath('settings.currency', 'EUR')->assertDontSee('SECRET-ANSWER-KEY');
        $this->getJson('/fr/data/site')->assertNotFound();
        $this->putJson('/admin/settings', ['values' => ['languages' => ['en']]])->assertUnprocessable();
        $this->putJson('/admin/settings', ['values' => ['contact_email' => 'bad', 'unregistered_key' => 'bad']])->assertUnprocessable();
        $this->putJson('/admin/settings', ['values' => ['logo' => '/brand/../../.env']])->assertUnprocessable();
        $this->putJson('/admin/settings', ['values' => ['social_links' => ['youtube' => 'javascript:alert(1)']]])->assertUnprocessable();
        app(SiteSettings::class)->all();
        $this->putJson('/admin/settings', ['values' => ['name' => $this->text('New name')]])->assertOk();
        $this->assertSame('New name', app(SiteSettings::class)->publicData('en')['name']);
        $this->get('/en')->assertViewHas('siteSettings', fn ($v) => $v['name'] === 'New name');
        $this->putJson('/admin/settings', ['values' => ['contact_email' => null]])->assertOk();
        $this->getJson('/en/data/site')->assertJsonPath('settings.contact_email', null);
    }

    public function test_home_editor_preserves_order_hides_disabled_blocks_and_production_requires_copy_approval(): void
    {
        $admin = $this->account('admin'); $this->actingAs($admin);
        $hidden = $this->section('testimonials', false); $hidden['content']['en']['body'] = 'HIDDEN COPY';
        $pending = $this->section('call_to_action', true, false); $pending['content']['en']['body'] = 'UNAPPROVED COPY';
        $this->putJson('/admin/home-sections', ['sections' => [$this->section('featured_courses'), $hidden, $this->section('hero'), $pending]])->assertOk();
        $this->getJson('/en/data/site')->assertJsonPath('sections.0.kind', 'featured_courses')->assertJsonPath('sections.1.kind', 'hero')->assertDontSee('HIDDEN COPY');
        $this->get('/en')->assertViewHas('homeSections', fn ($v) => count($v) === 3);
        $this->app->detectEnvironment(fn () => 'production'); config(['public-site.copy_approved' => true]);
        $this->getJson('/en/data/site')->assertJsonCount(2, 'sections')->assertDontSee('UNAPPROVED COPY')->assertDontSee('HIDDEN COPY');
        config(['public-site.copy_approved' => false]); $this->getJson('/en/data/site')->assertJsonCount(0, 'sections');
    }

    public function test_home_rejects_unknown_blocks_external_button_links_and_missing_translations(): void
    {
        $this->actingAs($this->account('admin'));
        $this->putJson('/admin/home-sections', ['sections' => [$this->section('raw_html')]])->assertUnprocessable();
        $s = $this->section(); $s['content']['en']['button_path'] = '//evil.test';
        $this->putJson('/admin/home-sections', ['sections' => [$s]])->assertUnprocessable();
        $s = $this->section(); unset($s['content']['fr']);
        $this->putJson('/admin/home-sections', ['sections' => [$s]])->assertUnprocessable();
        $this->assertDatabaseCount('home_sections', 0);
    }

    public function test_content_pages_are_immutable_revisions_with_explicit_publication_and_history(): void
    {
        $this->actingAs($this->account('admin'));
        $data = ['titles' => $this->text('Reviewed title'), 'bodies' => $this->text('Reviewed body')];
        $id = $this->postJson('/admin/pages/about/drafts', $data)->assertCreated()->assertJsonPath('version', 1)->assertJsonPath('status', 'draft')->json('id');
        $this->getJson('/en/data/pages/about')->assertNotFound();
        $this->postJson('/admin/pages/'.$id.'/publish', ['owner_approved' => false])->assertOk();
        $this->getJson('/en/data/pages/about')->assertJsonPath('body', 'Reviewed body')->assertDontSee('author_id');
        $data['bodies'] = $this->text('New draft');
        $new = $this->postJson('/admin/pages/about/drafts', $data)->assertCreated()->assertJsonPath('version', 2)->json('id');
        $this->getJson('/en/data/pages/about')->assertJsonPath('body', 'Reviewed body');
        $this->postJson('/admin/pages/'.$new.'/publish', ['owner_approved' => false])->assertOk();
        $this->assertDatabaseHas('content_pages', ['id' => $id, 'status' => 'archived']);
        $this->getJson('/admin/pages?slug=about')->assertJsonCount(2, 'data');
        $this->actingAs($this->student)->getJson('/admin/pages')->assertForbidden();
    }

    public function test_policy_publication_requires_super_admin_owner_attestation_and_all_three_languages(): void
    {
        $this->actingAs($this->account('admin'));
        $data = ['titles' => $this->text('Owner legal title'), 'bodies' => $this->text('Owner supplied legal text')];
        $id = $this->postJson('/admin/pages/privacy/drafts', $data)->assertCreated()->json('id');
        $this->postJson('/admin/pages/'.$id.'/publish', ['owner_approved' => true])->assertUnprocessable();
        $this->actingAs($this->account('super_admin'))->postJson('/admin/pages/'.$id.'/publish', ['owner_approved' => false])->assertUnprocessable();
        $this->postJson('/admin/pages/'.$id.'/publish', ['owner_approved' => true])->assertOk();
        $this->app->detectEnvironment(fn () => 'production');
        $this->getJson('/en/data/pages/privacy')->assertOk()->assertJsonPath('body', 'Owner supplied legal text');
        $this->get('/en/policies/privacy')->assertNotFound(); // Legacy checklist HTML stays closed until A wires reviewed content.
        $this->get('/en/policies/terms')->assertNotFound();
        $this->app->detectEnvironment(fn () => 'testing');
        $this->get('/en/policies/privacy')->assertOk()->assertViewHas('contentPage', fn ($p) => $p['version'] === 1);
        $data['bodies']['fr'] = null;
        $id = $this->postJson('/admin/pages/faq/drafts', $data)->assertCreated()->json('id');
        $this->postJson('/admin/pages/'.$id.'/publish', ['owner_approved' => false])->assertUnprocessable();
    }

    public function test_templates_validate_variables_plain_text_and_exact_locale_fallback_without_sending_mail(): void
    {
        $this->actingAs($this->account('admin'));
        $d = ['event' => 'approved', 'locale' => 'en', 'subject' => 'Welcome to {site_name}', 'body' => 'Open {url}'];
        $id = $this->putJson('/admin/notification-templates', $d)->assertOk()->json('id');
        $this->postJson('/admin/notification-templates/preview', $d)->assertJsonPath('body', 'Open /messages');
        $s = app(NotificationTemplates::class);
        $this->assertSame('Open /learning', $s->render('approved', 'en', '/learning')['body']);
        $this->assertSame(__('communication.approved', [], 'fr'), $s->render('approved', 'fr', '/learning')['subject']);
        $this->putJson('/admin/notification-templates', array_replace($d, ['body' => '<script>alert(1)</script>']))->assertUnprocessable();
        $this->putJson('/admin/notification-templates', array_replace($d, ['body' => '{password}']))->assertUnprocessable();
        $this->postJson('/admin/notification-templates/preview', array_replace($d, ['subject' => "Header\r\nBcc: evil"]))->assertUnprocessable();
        $this->putJson('/admin/notification-templates', array_replace($d, ['event' => 'unknown']))->assertUnprocessable();
        $m = new Message(['id' => 'test', 'event' => 'approved', 'locale' => 'en', 'url' => '/learning']);
        $html = (new PlatformMessage($m))->render();
        $this->assertStringContainsString('Open ', $html);
        app(SiteSettings::class)->save($this->account('admin'), ['name' => array_fill_keys(['ar','en','fr'], "Name\r\nBcc: injected")]);
        $this->assertStringNotContainsString("\n", $s->render('approved', 'en', '/learning')['subject']);
        $this->deleteJson('/admin/notification-templates/'.$id)->assertOk();
        $this->assertSame(__('communication.approved', [], 'en'), $s->render('approved', 'en', '/learning')['subject']);
        $this->actingAs($this->teacher)->getJson('/admin/notification-templates')->assertForbidden();
    }
}
