<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StagingTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function staff(bool $enrolled = true): User
    {
        $this->withoutVite();
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create(['password' => 'trial-password']);
        $user->forceFill(['status' => 'approved'] + ($enrolled ? [
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['retained-code'])),
            'two_factor_confirmed_at' => now(),
        ] : []))->save();
        $user->assignRole('admin');

        return $user;
    }

    public function test_staging_trial_skips_challenge_and_preserves_enrollment(): void
    {
        $user = $this->staff();
        $this->app->instance('env', 'staging');
        config(['fortify.staging_skip_two_factor' => true]);
        $secret = $user->two_factor_secret;
        $this->post('/login', ['login' => $user->email, 'password' => 'trial-password', 'portal' => 'admin'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk();
        $this->assertSame($secret, $user->fresh()->two_factor_secret);
        $this->assertSame(['retained-code'], $user->fresh()->recoveryCodes());
    }

    public function test_staging_trial_does_not_force_enrollment_but_still_checks_password(): void
    {
        $user = $this->staff(false);
        $this->app->instance('env', 'staging');
        config(['fortify.staging_skip_two_factor' => true]);
        $this->post('/login', ['login' => $user->email, 'password' => 'wrong-password', 'portal' => 'admin'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->actingAs($user)->get('/admin')->assertOk();
    }

    public function test_production_cannot_skip_challenge_even_when_trial_flag_is_on(): void
    {
        $user = $this->staff();
        $this->app->instance('env', 'production');
        config(['fortify.staging_skip_two_factor' => true]);
        $this->post('/login', ['login' => $user->email, 'password' => 'trial-password', 'portal' => 'admin'])
            ->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
    }
}
