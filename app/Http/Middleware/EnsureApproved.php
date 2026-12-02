<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Support\Portal;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Status can change while someone is signed in (suspended, for example).
 * An impersonating super admin keeps working on any account they opened.
 */
class EnsureApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status !== UserStatus::Approved->value && ! $request->session()->has('impersonator_id')) {
            $portal = Portal::fromPath($request->path());
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect(Portal::loginPath($portal))->withErrors(['login' => __('portal.status_'.$user->status)]);
        }

        return $next($request);
    }
}
