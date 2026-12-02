<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicPolishCopyTest extends TestCase
{
    public function test_home_marketing_has_explicit_three_language_copy_and_accessible_control_names(): void
    {
        $required = ['tagline', 'nav_vision', 'nav_programs', 'nav_teachers', 'menu_open', 'menu_close', 'admin_area', 'teacher_area', 'learning_area', 'start_action', 'hero_eyebrow', 'hero_title', 'hero_body', 'hero_secondary', 'slider_prev', 'slider_next'];
        foreach (['reading', 'family', 'beginning', 'transmission', 'units', 'assessment', 'circle'] as $section) {
            foreach (['title', 'body'] as $part) $required[] = 'home_'.$section.'_'.$part;
        }
        foreach (range(1, 4) as $step) foreach (['title', 'body'] as $part) $required[] = 'home_step_'.$step.'_'.$part;
        foreach (['ar', 'en', 'fr'] as $locale) {
            foreach ($required as $key) {
                $this->assertTrue(app('translator')->hasForLocale('public.'.$key, $locale), $locale.':'.$key);
                $value = app('translator')->get('public.'.$key, [], $locale, false);
                $this->assertIsString($value);
                $this->assertNotSame('', trim($value));
                $this->assertNotSame($value, app('translator')->get('public.copy_pending', [], $locale, false));
            }
        }
    }

    public function test_marketing_drafts_do_not_promise_credentials_prices_or_invented_results(): void
    {
        foreach (['ar', 'en', 'fr'] as $locale) {
            $copy = require lang_path($locale.'/public.php');
            foreach ($copy as $key => $value) {
                if (! str_starts_with($key, 'home_') && ! str_starts_with($key, 'hero_') && ! str_starts_with($key, 'highlight_')) continue;
                $this->assertDoesNotMatchRegularExpression('/[0-9٠-٩۰-۹€$%<>]|إجازة مضمونة|أفضل أكاديمية|تغيّر حياتك إلى الأبد|guaranteed|certified scholars|transformative|garanti|meilleure académie/iu', $value, $locale.':'.$key);
            }
            $this->assertNotSame($copy['slider_prev'], $copy['slider_next']);
            $this->assertNotSame($copy['menu_open'], $copy['menu_close']);
            foreach (['tagline', 'nav_vision', 'nav_programs', 'nav_teachers', 'login'] as $key) $this->assertLessThanOrEqual(40, mb_strlen($copy[$key]), $locale.':'.$key);
        }
        $this->assertStringContainsString('PUBLIC_SITE_COPY_APPROVED=false', file_get_contents(base_path('.env.example')), 'Drafting marketing copy must leave the example publication gate off.');
    }

    public function test_masterplan_definition_is_preserved_verbatim_and_approval_placeholders_remain(): void
    {
        $this->assertSame('أفئدة أكاديمية لتعليم القرآن الكريم واللغة العربية والمعارف الإسلامية، عبر مسارات متدرجة تراعي عمر المتعلم ومستواه، وتجمع بين التلقي المنضبط، والتطبيق، والمتابعة القريبة.', __('public.home_about_body', [], 'ar'));
        foreach (['ar', 'en', 'fr'] as $locale) {
            foreach (['copy_pending', 'operator_pending', 'teacher_pending', 'prices_pending', 'legal_pending', 'draft_notice'] as $key) {
                $this->assertTrue(app('translator')->hasForLocale('public.'.$key, $locale));
                $this->assertNotSame('', trim(app('translator')->get('public.'.$key, [], $locale, false)));
            }
        }
    }
}
