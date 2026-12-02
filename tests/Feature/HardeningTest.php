<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role): User
    {
        $this->seed(RoleSeeder::class);
        $user = User::factory()->create();
        $user->forceFill(['status' => 'approved'])->save();
        $user->assignRole($role);

        return $user;
    }

    public function test_all_staff_are_gated_until_a_valid_code_confirms_enrollment(): void
    {
        foreach (['admin', 'super_admin', 'teacher'] as $role) {
            $user = $this->account($role);
            $this->actingAs($user)->get('/dashboard')->assertRedirect('/account/security');
            $this->get('/messages')->assertRedirect('/account/security');
            $this->getJson('/admin/people')->assertStatus(423);
            $this->get('/account/security')->assertOk()->assertInertia(fn ($p) => $p->where('enabled', false));
            $this->post('/user/two-factor-authentication')->assertRedirect('/user/confirm-password');
            $this->withSession(['auth.password_confirmed_at' => time()])->post('/user/two-factor-authentication')->assertRedirect();
            $user->refresh();
            $this->assertNotNull($user->two_factor_secret);
            $this->assertStringContainsString($user->email, rawurldecode($user->twoFactorQrCodeUrl()));
            $this->get('/dashboard')->assertRedirect('/account/security');
            $this->getJson('/user/two-factor-qr-code')->assertOk()->assertJsonStructure(['svg'])->assertHeader('Cache-Control', 'no-store, private');
            $this->post('/user/confirmed-two-factor-authentication', ['code' => 'bad'])->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
            $this->post('/user/confirmed-two-factor-authentication', ['code' => ['invalid']])->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');
            $code = (new Google2FA)->getCurrentOtp(decrypt($user->two_factor_secret));
            $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])->assertSessionHasNoErrors();
            $this->get('/dashboard')->assertRedirect($role === 'teacher' ? '/teacher' : '/admin');
            $this->delete('/user/two-factor-authentication')->assertForbidden();
            $this->get($role === 'teacher' ? '/teacher' : '/admin')->assertOk();
            $this->post('/logout');
        }
    }

    public function test_confirmed_staff_login_requires_otp_and_recovery_codes_are_single_use(): void
    {
        $user = $this->account('admin');
        $user->forceFill(['password' => 'correct-horse-battery', 'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['single-use-code'])), 'two_factor_confirmed_at' => now()])->save();
        $login = ['login' => $user->email, 'password' => 'correct-horse-battery', 'portal' => 'admin'];
        $this->post('/login', $login)->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->post('/two-factor-challenge', ['code' => 'bad'])->assertSessionHasErrors('code');
        $this->post('/two-factor-challenge', ['recovery_code' => 'single-use-code'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains('single-use-code', $user->fresh()->recoveryCodes());
        $this->get('/user/two-factor-recovery-codes')->assertRedirect('/user/confirm-password');
        $this->withSession(['auth.password_confirmed_at' => time()])->getJson('/user/two-factor-recovery-codes')->assertOk();
        $this->post('/user/two-factor-recovery-codes')->assertRedirect();
        $this->assertNotContains('single-use-code', $user->fresh()->recoveryCodes());
        $this->post('/logout');
        $this->post('/login', $login)->assertRedirect('/two-factor-challenge');
        $this->post('/two-factor-challenge', ['recovery_code' => 'single-use-code'])->assertSessionHasErrors('recovery_code');
        Cache::flush();
        $this->post('/two-factor-challenge', ['code' => (new Google2FA)->getCurrentOtp('JBSWY3DPEHPK3PXP')])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_headers_apply_to_cached_pages_and_auth_and_can_be_enforced(): void
    {
        config(['security.csp_enforce' => false, 'public-site.cache_seconds' => 300]);
        foreach (['/ar', '/ar'] as $url) {
            $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Content-Security-Policy-Report-Only');
        }
        config(['security.csp_enforce' => true, 'security.hsts' => true]);
        $r = $this->get('https://localhost/login')->assertOk()->assertHeader('Content-Security-Policy')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->assertStringContainsString("script-src 'self' '".\App\Support\Theme::scriptHash()."';", $r->headers->get('Content-Security-Policy'));
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->actingAs($this->account('student'))->get('/student')->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_login_and_two_factor_attempts_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'rate@example.test', 'password' => 'wrong'])->assertSessionHasErrors();
        }
        $this->post('/login', ['login' => 'rate@example.test', 'password' => 'wrong'])->assertStatus(429);
        for ($i = 0; $i < 5; $i++) {
            $this->withSession(['login.id' => 123])->post('/two-factor-challenge', ['code' => 'bad']);
        }
        $this->withSession(['login.id' => 123])->post('/two-factor-challenge', ['code' => 'bad'])->assertStatus(429);
    }

    public function test_impersonation_cannot_change_security_or_request_private_exports(): void
    {
        $user = $this->account('student');
        $this->actingAs($user)->withSession(['impersonator_id' => 999])->get('/account/security')->assertForbidden();
        $this->post('/user/two-factor-authentication')->assertForbidden();
        $this->get('/account/privacy')->assertForbidden();
    }
}
