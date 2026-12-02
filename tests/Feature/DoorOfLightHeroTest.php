<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Tests\TeachingCase;

class DoorOfLightHeroTest extends TeachingCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['public-site.copy_approved' => false]);
        Cache::flush();
    }

    public function test_home_has_one_accessible_translated_text_heading_and_local_scene_with_working_targets(): void
    {
        $verses = [
            'ar' => '﴿ إِنَّ هَٰذَا الْقُرْآنَ يَهْدِي لِلَّتِي هِيَ أَقْوَمُ ﴾',
            'en' => '“Indeed, this Qur’an guides to that which is most suitable.”',
            'fr' => '« Certes, ce Coran guide vers ce qu’il y a de plus droit »',
        ];
        $this->lesson(['body' => 'PRIVATE-HERO-LESSON']);
        foreach ($verses as $locale => $verse) {
            $response = $this->get('/'.$locale)->assertOk()
                ->assertSee(__('public.door_title', [], $locale))->assertSee(__('public.door_body', [], $locale))
                ->assertSee($verse)->assertDontSee('polish-hero', false)->assertDontSee('data-entering', false);
            foreach (['SECRET-ANSWER-KEY', 'Original text', 'PRIVATE-HERO-LESSON', $this->teacher->email, $this->student->email] as $secret) $response->assertDontSee($secret);
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="UTF-8">'.$response->getContent());
            $xpath = new \DOMXPath($doc);
            $this->assertSame(1, $xpath->query('//h1')->length);
            $this->assertSame(1, $xpath->query('//*[@data-door-hero and @aria-labelledby="door-title"]//h1[@id="door-title"]')->length);
            $this->assertSame(2, $xpath->query('//*[@data-door-hero]//a')->length);
            $programUrl = \App\Support\PublicSite::url('programs', $locale);
            $this->assertSame(1, $xpath->query('//*[@data-door-hero]//a[@href="'.$programUrl.'"]')->length);
            $this->assertSame(1, $xpath->query('//*[@data-door-hero]//a[@href="#why-us"]')->length);
            $this->assertSame(1, $xpath->query('//*[@id="why-us"]')->length);
            $this->assertSame(0, $xpath->query('//*[@data-door-hero]//*[local-name()="image" or local-name()="text" or local-name()="foreignObject"]')->length);
            $this->assertSame(1, $xpath->query('//script[starts-with(@src,"/door-of-light.js?v=") and @type="module"]')->length);
            $ids = [];
            foreach ($xpath->query('//*[@id]') as $element) {
                $id = $element->getAttribute('id');
                $this->assertNotContains($id, $ids, 'SVG and section IDs must be unique: '.$id);
                $ids[] = $id;
            }
            // Every local SVG reference must resolve exactly once (including reflected geometry).
            // This catches broken masks/patterns/gradients while keeping the illustration decorative.
            foreach ($xpath->query('//*[@data-door-hero]//svg//*[@href or @fill or @mask]') as $element) {
                foreach (['href', 'fill', 'mask'] as $attribute) {
                    $value = $element->getAttribute($attribute);
                    if (preg_match('/^(?:#|url\(#)([\w-]+)\)?$/', $value, $match)) {
                        $this->assertSame(1, $xpath->query('//*[@id="'.$match[1].'"]')->length, 'Unresolved SVG reference: '.$value);
                    }
                }
            }
            $this->assertSame(1, $xpath->query('//*[@data-door-hero]//*[@aria-hidden="true"]//img[@alt="" and @class="door-hero__photo"]')->length);
            $this->get('/'.$locale.'/programs')->assertOk()->assertDontSee('data-door-hero', false)->assertDontSee('/door-of-light.js', false);
        }
    }

    public function test_drafts_remain_hidden_in_production_until_explicit_approval_for_guests_and_students(): void
    {
        $this->app->instance('env', 'production');
        foreach (['ar', 'en', 'fr'] as $locale) {
            foreach ([null, $this->student] as $user) {
                if ($user) $this->actingAs($user);
                $response = $this->get('/'.$locale)->assertOk()->assertSee(__('public.copy_pending', [], $locale));
                foreach (['door_kicker', 'door_title', 'door_body', 'door_how'] as $key) $response->assertDontSee(__('public.'.$key, [], $locale));
                $response->assertDontSee('SECRET-ANSWER-KEY')->assertDontSee('Original text')->assertDontSee($this->teacher->email);
                auth()->forgetGuards();
            }
            config(['public-site.copy_approved' => true]);
            $this->get('/'.$locale)->assertOk()->assertSee(__('public.door_title', [], $locale))->assertSee(__('public.door_body', [], $locale));
            config(['public-site.copy_approved' => false]);
        }
    }
}
