<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($request->isMethod('POST') && $request->routeIs('register.store', 'password.email', 'password.update', 'password.confirm.store', 'two-factor.enable', 'two-factor.confirm', 'two-factor.regenerate-recovery-codes')) {
            $key = 'sensitive:'.$request->route()->getName().':'.($user?->id ?? $request->ip());
            abort_if(RateLimiter::tooManyAttempts($key, 10), 429);
            RateLimiter::hit($key, 60);
        }
        if ($user && ! $user->isApproved() && ! $request->session()->has('impersonator_id') && ! $request->routeIs('logout')) {
            return app(EnsureApproved::class)->handle($request, $next);
        }
        // An impersonator cannot alter the target's credentials, privacy or security settings.
        if ($request->session()->has('impersonator_id')) {
            abort_if($request->is('account/*', 'user/*', 'admin/privacy', 'admin/privacy/*'), 403);

            return $next($request);
        }
        if ($user && $request->routeIs('two-factor.confirm')) {
            Validator::make($request->all(), ['code' => ['required', 'string', 'regex:/^[0-9]{6}$/']])->validateWithBag('confirmTwoFactorAuthentication');
        }
        if ($user?->needsStaffTwoFactor()) {
            abort_if($request->routeIs('two-factor.disable'), 403);
            $skipForStaging = app()->environment('staging') && config('fortify.staging_skip_two_factor');
            if (! $skipForStaging && ! $user->hasEnabledTwoFactorAuthentication() && ! $request->routeIs(
                'account.security', 'logout', 'locale', 'password.confirm', 'password.confirm.store',
                'password.confirmation', 'two-factor.enable', 'two-factor.confirm', 'two-factor.qr-code',
                'two-factor.secret-key', 'two-factor.recovery-codes', 'two-factor.regenerate-recovery-codes'
            )) {
                return $request->expectsJson()
                    ? response()->json(['message' => __('hardening.two_factor_required')], 423)
                    : redirect()->route('account.security');
            }
        }

        return $next($request);
    }
}
