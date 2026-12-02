<?php

namespace App\Http\Middleware;

use App\Models\Payment;
use App\Models\User;
use App\Navigation\Navigation;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** @return array<string, mixed> */
    public function share(Request $request): array
    {
        $user = $request->user();
        $locale = app()->getLocale();

        return [
            ...parent::share($request),
            'locale' => $locale,
            'dir' => $locale === 'ar' ? 'rtl' : 'ltr',
            'navigation' => fn () => app(Navigation::class)->for($user),
            'siteSettings' => fn () => app(\App\Services\SiteSettings::class)->publicData(),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'username' => $user->username,
                    'role' => $user->role,
                    'is_child' => $user->isChild(),
                    'two_factor' => $user->two_factor_confirmed_at !== null,
                ] : null,
            ],
            'teacherProfileIncomplete' => fn () => $user?->hasRole('teacher') ? app(\App\Services\InstructorProfiles::class)->incomplete(\App\Models\InstructorProfile::where('user_id', $user->id)->first()) : null,
            'impersonating' => $request->session()->has('impersonator_id'),
            // Staff see how many sign-ups wait for them, in the top bar.
            'pendingApprovals' => fn () => $user?->staffCan('users.manage')
                ? User::where('status', 'pending')->count()
                : null,
            'awaitingTransfers' => fn () => $user?->staffCan('payments.manage')
                ? Payment::where('gateway', 'bank_transfer')->where('status', 'processing')->count()
                : null,
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }
}
