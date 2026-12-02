<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardianChildTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function guardian(): User
    {
        $user = User::create(['name' => 'G', 'email' => uniqid().'@example.test', 'password' => 'correct-horse-battery']);
        $user->forceFill(['status' => 'approved'])->save();
        $user->assignRole(Role::Guardian->value);

        return $user;
    }

    public function test_a_guardian_adds_a_child_without_an_email_and_the_child_can_sign_in(): void
    {
        $guardian = $this->guardian();

        $this->actingAs($guardian)->post('/guardian/children', [
            'name' => 'Little One', 'username' => 'Little.One', 'age_group' => '8-10', 'password' => 'a-good-passphrase', 'accept_consent' => true, 'policy_version' => config('privacy.policy_version'),
        ])->assertRedirect();

        $child = User::where('username', 'little.one')->firstOrFail();
        $this->assertNull($child->email);
        $this->assertSame($guardian->id, $child->guardian_id);
        $this->assertSame('approved', $child->status);
        $this->assertTrue($child->hasRole('student'));

        auth()->logout();
        $this->post('/login', ['login' => 'little.one', 'password' => 'a-good-passphrase', 'accept_consent' => true, 'policy_version' => config('privacy.policy_version'), 'portal' => 'learner'])
            ->assertRedirect('/dashboard');
    }

    public function test_usernames_are_unique_and_restricted_to_a_safe_alphabet(): void
    {
        $guardian = $this->guardian();
        $this->actingAs($guardian);
        $ok = ['name' => 'A', 'username' => 'taken.name', 'age_group' => '5-7', 'password' => 'a-good-passphrase', 'accept_consent' => true, 'policy_version' => config('privacy.policy_version')];

        $this->post('/guardian/children', $ok)->assertSessionDoesntHaveErrors();
        $this->post('/guardian/children', $ok)->assertSessionHasErrors('username');
        $this->post('/guardian/children', ['username' => 'bad name!'] + $ok)->assertSessionHasErrors('username');
        $this->post('/guardian/children', ['age_group' => '99'] + ['username' => 'fine.one'] + $ok)->assertSessionHasErrors('age_group');
    }

    public function test_a_guardian_sees_and_removes_only_their_own_children(): void
    {
        $mine = $this->guardian();
        $other = $this->guardian();
        $theirChild = User::create(['name' => 'Theirs', 'username' => 'theirs', 'password' => 'a-good-passphrase', 'accept_consent' => true, 'policy_version' => config('privacy.policy_version'), 'guardian_id' => $other->id]);

        $this->actingAs($mine)->delete("/guardian/children/{$theirChild->id}")->assertForbidden();
        $this->assertNotNull($theirChild->fresh());

        $this->get('/guardian/children')->assertInertia(fn ($p) => $p->has('children', 0));
    }

    public function test_a_student_cannot_use_the_guardian_area(): void
    {
        $student = User::create(['name' => 'S', 'email' => 's@example.test', 'password' => 'correct-horse-battery']);
        $student->forceFill(['status' => 'approved'])->save();
        $student->assignRole(Role::Student->value);

        $this->actingAs($student)->post('/guardian/children', [])->assertForbidden();
    }
}
