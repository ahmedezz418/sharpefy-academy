<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\RegisterResponse;
use App\Models\User;
use App\Support\Portal;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use App\Actions\Fortify\StagingTwoFactorRedirect;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutContract;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RegisterContract::class, RegisterResponse::class);
        $this->app->singleton(LogoutContract::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(StagingTwoFactorRedirect::class);

        Fortify::loginView(fn () => Inertia::render('Auth/Login', ['portal' => Portal::LEARNER]));
        Fortify::registerView(fn () => Inertia::render('Auth/Register', [
            'policyVersion' => config('privacy.policy_version'), 'policyReady' => config('privacy.policy_approved'),
        ]));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('Auth/ForgotPassword'));
        Fortify::resetPasswordView(fn (Request $r) => Inertia::render('Auth/ResetPassword', [
            'token' => $r->route('token'),
            'email' => $r->query('email'),
        ]));
        Fortify::twoFactorChallengeView(fn () => Inertia::render('Auth/TwoFactor'));
        Fortify::confirmPasswordView(fn () => Inertia::render('Auth/ConfirmPassword'));

        // One backend, three entry points. A wrong-portal attempt fails exactly like a
        // wrong password, so the form never reveals which accounts exist or what role they hold.
        Fortify::authenticateUsing(function (Request $request) {
            $login = Str::lower(trim((string) $request->input('login')));
            $user = User::query()->where('email', $login)->orWhere('username', $login)->first();

            if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
                return null;
            }

            $portal = Portal::normalize($request->input('portal'));
            if (! in_array($user->role, Portal::rolesFor($portal), true) && ! ($portal === Portal::ADMIN && \App\Support\StaffPermissions::custom($user))) {
                return null;
            }

            // Correct password and portal: now it is safe to say why access is blocked.
            if (! $user->isApproved()) {
                throw ValidationException::withMessages(['login' => __('portal.status_'.$user->status)]);
            }

            $user->forceFill(['last_login_at' => now()])->save();

            return $user;
        });

        RateLimiter::for('login', function (Request $request) {
            $key = Str::transliterate(Str::lower((string) $request->input('login')).'|'.$request->ip());

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }
}
