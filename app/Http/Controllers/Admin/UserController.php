<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(Role::values())],
            'status' => ['nullable', Rule::in(array_column(UserStatus::cases(), 'value'))],
        ]);

        $users = User::query()
            ->with('roles:id,name', 'guardian:id,name')
            ->when($filters['q'] ?? null, function ($q, $term) {
                $q->where(fn ($w) => $w
                    ->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('username', 'like', "%{$term}%"));
            })
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->role($role))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            // Pending first: the approval queue is what an admin comes here for.
            ->orderByRaw("status = 'pending' desc")
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'username' => $u->username,
                'phone' => $u->phone,
                'role' => $u->role,
                'status' => $u->status,
                'guardian' => $u->guardian?->name,
                'created_at' => $u->created_at?->toIso8601String(),
                'timezone' => $u->timezone, 'last_login_at' => $u->last_login_at?->toIso8601String(),
                'can_manage' => $request->user()->can('manage', $u),
                'can_impersonate' => $request->user()->can('impersonate', $u),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => [
                'q' => $filters['q'] ?? '',
                'role' => $filters['role'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
            'overview' => ['total' => User::count(), 'students' => User::role('student')->count(), 'teachers' => User::role('teacher')->count(), 'pending' => User::where('status', 'pending')->count()],
            'roles' => Role::values(),
            'statuses' => array_column(UserStatus::cases(), 'value'),
        ]);
    }

    public function approve(Request $request, User $user): RedirectResponse
    {
        $this->authorize('manage', $user);

        $user->forceFill([
            'status' => UserStatus::Approved->value,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
            'rejection_reason' => null,
        ])->save();

        $this->audit($request, $user, 'user.approved');

        return back()->with('status', 'saved');
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        $this->authorize('manage', $user);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $user->forceFill([
            'status' => UserStatus::Rejected->value,
            'rejection_reason' => $data['reason'] ?? null,
        ])->save();

        $this->audit($request, $user, 'user.rejected', ['reason' => $data['reason'] ?? null]);

        return back()->with('status', 'saved');
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->authorize('manage', $user);

        $user->forceFill(['status' => UserStatus::Suspended->value])->save();
        // End any session the suspended person already has open.
        \DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->audit($request, $user, 'user.suspended');

        return back()->with('status', 'saved');
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->authorize('manage', $user);

        $user->forceFill(['status' => UserStatus::Approved->value])->save();
        $this->audit($request, $user, 'user.reactivated');

        return back()->with('status', 'saved');
    }

    /** Teachers are never self-registered: an admin creates them, they set their own password. */
    public function storeTeacher(Request $request): RedirectResponse
    {
        $this->authorize('createTeacher', User::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $teacher = User::create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'phone' => $data['phone'] ?? null,
            'password' => Str::random(40), // never used: the teacher sets their own through the reset link
            'locale' => app()->getLocale(),
        ]);
        $teacher->forceFill([
            'status' => UserStatus::Approved->value,
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
        ])->save();
        $teacher->assignRole(Role::Teacher->value);

        Password::sendResetLink(['email' => $teacher->email]);
        $this->audit($request, $teacher, 'user.teacher_created');

        return back()->with('status', 'teacher_created');
    }

    private function audit(Request $request, User $target, string $event, array $props = []): void
    {
        activity('users')
            ->causedBy($request->user())
            ->performedOn($target)
            ->withProperties($props)
            ->event($event)
            ->log($event);
    }
}
