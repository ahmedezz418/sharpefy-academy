<?php

namespace Tests\Feature;

use App\Enums\ProgramState;
use App\Support\PublicSite;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PublicTranslationCoverageTest extends TestCase
{
    public function test_all_server_locale_tables_have_matching_nonempty_translations(): void
    {
        $catalogues = [];
        foreach (['ar', 'en', 'fr'] as $locale) {
            $catalogues[$locale] = [];
            foreach (File::allFiles(lang_path($locale)) as $file) {
                if ($file->getExtension() !== 'php') continue;
                foreach (Arr::dot(require $file->getPathname()) as $key => $value) {
                    $fullKey = str_replace([DIRECTORY_SEPARATOR, '.php'], ['.', ''], $file->getRelativePathname()).'.'.$key;
                    $catalogues[$locale][$fullKey] = $value;
                }
            }
            ksort($catalogues[$locale]);
            foreach ($catalogues[$locale] as $key => $value) $this->assertTrue(is_string($value) && trim($value) !== '', $locale.':'.$key);
        }
        $this->assertSame(array_keys($catalogues['ar']), array_keys($catalogues['en']));
        $this->assertSame(array_keys($catalogues['ar']), array_keys($catalogues['fr']));
    }

    public function test_public_blade_translation_keys_exist_in_each_locale_without_fallback(): void
    {
        $keys = ['public.teachers_lead'];
        foreach (File::allFiles(resource_path('views')) as $file) {
            $source = $file->getContents();
            $path = str_replace('\\', '/', $file->getRelativePathname());
            // All literal public translations, plus every translation in the public view tree.
            preg_match_all('/(?:__|@lang|trans|trans_choice)\s*\(\s*([\'\"])([a-zA-Z_][a-zA-Z0-9_.-]*)\1\s*(?=[,)])/', $source, $matches);
            foreach ($matches[2] as $key) if (str_starts_with($path, 'public/') || str_starts_with($path, 'forms/') || $path === 'layouts/public.blade.php' || str_starts_with($key, 'public.')) $keys[] = $key;
            preg_match_all('/\$bodyText\(\s*[\'\"]([a-zA-Z0-9_]+)[\'\"]\s*\)/', $source, $bodyMatches);
            foreach ($bodyMatches[1] as $key) $keys[] = 'public.'.$key;
        }
        // Enumerated dynamic keys in public controllers/views, including policy body and status labels.
        foreach (PublicSite::PAGES as $page) $keys[] = 'public.'.$page;
        foreach (PublicSite::POLICIES as $policy) { $keys[] = 'public.policy_'.$policy; $keys[] = 'public.policy_body_'.$policy; }
        foreach (ProgramState::cases() as $state) $keys[] = 'state.'.$state->value;
        foreach (range(1, 7) as $day) $keys[] = 'weekday.'.$day;
        foreach (['attendance', 'completion', 'level_report', 'ijazah', 'issued', 'revoked', 'valid'] as $kind) $keys[] = 'certificates.'.$kind;
        foreach (range(0, 5) as $i) $keys[] = 'public.goal_'.$i;
        foreach (range(0, 12) as $i) { $keys[] = 'public.faq_q'.$i; $keys[] = 'public.faq_a'.$i; }
        foreach (['about', 'approach', 'children'] as $stem) foreach (['title', 'body', 'extra'] as $suffix) $keys[] = 'public.'.$stem.'_'.$suffix;
        $missing = [];
        foreach (array_unique($keys) as $key) foreach (['ar', 'en', 'fr'] as $locale) {
            if (! app('translator')->hasForLocale($key, $locale)) { $missing[] = $locale.':'.$key; continue; }
            $this->assertNotSame('', trim((string) app('translator')->get($key, [], $locale, false)), $locale.': empty '.$key);
        }
        $this->assertSame([], $missing, 'Missing public translations: '.implode(', ', $missing));
    }
}
