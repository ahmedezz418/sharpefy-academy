<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPortalTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function user(Role $role, string $status = 'approved', array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => ucfirst($role->value),
            'email' => $role->value.'-'.uniqid().'@example.test',
            'password' => self::PASSWORD,
        ]);
        $user->forceFill(['status' => $status])->save();
        $user->assignRole($role->value);

        return $user;
    }

    public function test_each_role_signs_in_through_its_own_portal_and_lands_on_its_dashboard(): void
    {
        $cases = [
            [Role::Student, 'learner', '/student'],
            [Role::Guardian, 'learner', '/guardian'],
            [Role::Teacher, 'teacher', '/teacher'],
            [Role::Admin, 'admin', '/admin'],
            [Role::SuperAdmin, 'admin', '/admin'],
        ];

        foreach ($cases as [$role, $portal, $home]) {
            $user = $this->user($role);
            $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD, 'portal' => $portal])
                ->assertRedirect('/dashboard');
            if (in_array($role, [Role::Teacher, Role::Admin, Role::SuperAdmin], true)) {
                $this->get('/dashboard')->assertRedirect('/account/security');
                $this->get($home)->assertRedirect('/account/security');
            } else {
                $this->get('/dashboard')->assertRedirect($home);
                $this->get($home)->assertOk();
            }
            $this->post('/logout');
        }
    }

    public function test_the_wrong_portal_fails_exactly_like_a_wrong_password(): void
    {
        $student = $this->user(Role::Student);

        $wrongPortal = $this->post('/login', ['login' => $student->email, 'password' => self::PASSWORD, 'portal' => 'admin']);
        $wrongPassword = $this->post('/login', ['login' => $student->email, 'password' => 'nope-nope-nope', 'portal' => 'learner']);

        $wrongPortal->assertSessionHasErrors('login');
        $this->assertSame(
            session('errors')->get('login'),
            $wrongPassword->baseResponse->getSession()->get('errors')->get('login'),
        );
        $this->assertGuest();
    }

    public function test_an_unapproved_account_is_told_why_only_after_the_correct_password(): void
    {
        $pending = $this->user(Role::Student, 'pending');

        $this->post('/login', ['login' => $pending->email, 'password' => 'wrong-password-x', 'portal' => 'learner'])
            ->assertSessionHasErrors('login');
        $withWrong = session('errors')->first('login');

        $this->post('/login', ['login' => $pending->email, 'password' => self::PASSWORD, 'portal' => 'learner'])
            ->assertSessionHasErrors('login');

        $this->assertNotSame($withWrong, session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_a_child_signs_in_with_a_username_and_no_email(): void
    {
        $guardian = $this->user(Role::Guardian);
        $child = $this->user(Role::Student, 'approved', [
            'email' => null, 'username' => 'little.one', 'guardian_id' => $guardian->id,
        ]);

        $this->post('/login', ['login' => 'Little.One', 'password' => self::PASSWORD, 'portal' => 'learner'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($child);
    }

    public function test_registration_creates_a_pending_account_and_does_not_sign_in(): void
    {
        $this->post('/register', [
            'name' => 'New Parent', 'email' => 'New@Example.test', 'role' => 'guardian',
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'accept_terms' => true, 'policy_version' => config('privacy.policy_version'),
        ])->assertRedirect('/login');

        $this->assertGuest();
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('pending', $user->status);
        $this->assertTrue($user->hasRole('guardian'));
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_nobody_can_register_as_staff_or_teacher(): void
    {
        foreach (['admin', 'super_admin', 'teacher'] as $role) {
            $this->post('/register', [
                'name' => 'Sneaky', 'email' => "sneaky-{$role}@example.test", 'role' => $role,
                'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD, 'accept_terms' => true,
            ])->assertSessionHasErrors('role');
        }
        $this->assertSame(0, User::count());
    }

    public function test_dashboards_are_closed_to_other_roles_and_to_guests(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/teacher')->assertRedirect('/teacher/login');
        $this->get('/student')->assertRedirect('/login');

        $this->actingAs($this->user(Role::Student));
        $this->get('/admin')->assertForbidden();
        $this->get('/teacher')->assertForbidden();
        $this->get('/guardian')->assertForbidden();
    }

    public function test_a_suspended_account_is_signed_out_on_its_next_request(): void
    {
        $student = $this->user(Role::Student);
        $this->actingAs($student)->get('/student')->assertOk();

        $student->forceFill(['status' => 'suspended'])->save();

        $this->get('/student')->assertRedirect('/login');
        $this->assertGuest();
    }
}
