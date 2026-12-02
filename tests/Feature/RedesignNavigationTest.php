<?php

namespace Tests\Feature;

use App\Navigation\Navigation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TeachingCase;

class RedesignNavigationTest extends TeachingCase
{
    public function test_every_visible_link_exists_and_opens_for_each_role(): void
    {
        foreach (['admin', 'super_admin', 'teacher', 'student', 'guardian'] as $role) {
            $user = $this->account($role);
            foreach (app(Navigation::class)->for($user) as $group) {
                foreach ($group['items'] as $item) {
                    $route = Route::getRoutes()->match(Request::create($item['href']));
                    $this->assertContains('GET', $route->methods());
                    $this->actingAs($user)->get($item['href'])->assertSuccessful();
                    $this->assertSame(['ar', 'en', 'fr'], array_keys($item['labels']));
                }
            }
        }
    }

    public function test_children_pending_accounts_and_unenrolled_staff_have_only_permitted_links(): void
    {
        $child = $this->account('student', ['guardian_id' => $this->account('guardian')->id]);
        $links = collect(app(Navigation::class)->for($child))->pluck('items')->flatten(1)->pluck('href');
        $this->assertNotContains('/billing', $links);
        $this->assertNotContains('/assistant', $links);
        $this->assertNotContains('/account/privacy', $links);
        $child->forceFill(['status' => 'pending'])->save();
        $this->assertSame([], app(Navigation::class)->for($child));
        $this->teacher->forceFill(['two_factor_confirmed_at' => null])->save();
        $this->assertSame(['/account/security'], collect(app(Navigation::class)->for($this->teacher))->pluck('items')->flatten(1)->pluck('href')->all());
    }
}
