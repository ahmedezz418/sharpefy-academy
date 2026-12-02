<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Support\StaffPermissions;

class StaffRole extends \Spatie\Permission\Middleware\RoleMiddleware
{
    public function handle($request, Closure $next, $role, $guard = null)
    {
        // Custom staff enter existing admin routes; screen and policy permission checks still apply.
        if ($request->user() && StaffPermissions::custom($request->user()) && in_array('admin', explode('|', $role), true)) return $next($request);
        return parent::handle($request, $next, $role, $guard);
    }
}
