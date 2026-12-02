<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Support\Theme;
use Illuminate\Support\Facades\Cache;
use Tests\TeachingCase;

class ThemeAndSlidersTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
        config(['security.csp_enforce' => true]);
    }

    public function test_public_offline_and_auth_responses_bootstrap_the_same_theme_before_assets_with_exact_csp_hash(): void
    {
        foreach (['ar', 'en', 'fr'] as $locale) {
            foreach (['', '/programs', '/programs/test', '/categories', '/instructors', '/offline'] as $path) {
                $response = $this->get('/'.$locale.$path)->assertOk();
                $this->assertThemeHead($response->getContent());
                $response->assertHeader('Content-Security-Policy');
                $this->assertStringContainsString("'".Theme::scriptHash()."'", $response->headers->get('Content-Security-Policy'));
                $response->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('Original text')->assertDontSee($this->student->email);
            }
        }
        foreach (['/login', '/teacher/login', '/admin/login', '/forgot-password'] as $path) {
            $this->assertThemeHead($this->get($path)->assertOk()->getContent());
        }
        // A cached response must contain the same authorized bootstrap bytes as a fresh response.
        $this->get('/ar')->assertHeader('X-Public-Cache', 'HIT')->assertSee(Theme::bootstrapScript(), false);
    }

    public function test_student_shell_and_plain_layout_share_the_early_bootstrap_without_private_material(): void
    {
        foreach (['/student', '/learning'] as $path) {
            $response = $this->actingAs($this->student)->get($path)->assertOk()
                ->assertDontSee('SECRET-ANSWER-KEY');
            $this->assertThemeHead($response->getContent());
        }
        $this->assertThemeHead(view('layouts.plain')->render());
    }

    public function test_every_rendered_slider_places_two_named_arrows_inside_its_track_frame_without_a_toggle(): void
    {
        $category = Category::create(['slug' => 'theme-sliders', 'name' => ['ar' => 'تصنيف', 'en' => 'Category', 'fr' => 'Catégorie'], 'active' => true, 'show_on_home' => true]);
        $this->program->update(['category_id' => $category->id]);
        foreach (['ar', 'en', 'fr'] as $locale) {
            foreach (['', '/categories'] as $path) {
                $response = $this->get('/'.$locale.$path)->assertOk()
                    ->assertDontSee('data-af-slider-toggle', false)->assertDontSee('af-slider-controls', false);
                $doc = new \DOMDocument;
                @$doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
                $xpath = new \DOMXPath($doc);
                $tracks = $xpath->query('//*[@data-af-slider-track]');
                $this->assertGreaterThan(0, $tracks->length);
                foreach ($tracks as $track) {
                    $this->assertStringContainsString('af-slider-frame', $track->parentNode->getAttribute('class'));
                    foreach (['prev', 'next'] as $direction) {
                        $buttons = $xpath->query('./button[@data-af-slider-'.$direction.']', $track->parentNode);
                        $this->assertSame(1, $buttons->length);
                        $this->assertSame(__('public.slider_'.$direction, [], $locale), $buttons->item(0)->getAttribute('aria-label'));
                        $this->assertTrue($buttons->item(0)->hasAttribute('disabled'));
                    }
                }
            }
        }
    }

    private function assertThemeHead(string $html): void
    {
        $doc = new \DOMDocument;
        @$doc->loadHTML($html);
        $xpath = new \DOMXPath($doc);
        $scripts = $xpath->query('//head/script[not(@src) and not(@type)]');
        $this->assertSame(1, $scripts->length);
        $script = $scripts->item(0);
        $this->assertSame(Theme::bootstrapScript(), $script->textContent);
        $this->assertSame('dark light', $xpath->query('//meta[@name="color-scheme"]')->item(0)->getAttribute('content'));
        $this->assertSame(1, $xpath->query('//meta[@name="theme-color"]')->length);
        $this->assertSame(0, $xpath->query('preceding-sibling::link[@rel="stylesheet"] | preceding-sibling::script[@src]', $script)->length);
        $this->assertStringContainsString('background-color: var(--af-bg)', $html);
        $this->assertStringContainsString('no-transition', $html);
    }
}
