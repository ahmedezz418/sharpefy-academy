<?php

namespace App\Http\Middleware;

use App\Support\StaffPermissions;
use Closure;
use Illuminate\Http\Request;

class AuthorizeStaffScreen
{
    public function handle(Request $r, Closure $next)
    {
        $u = $r->user();
        if ($u && StaffPermissions::custom($u)) {
            $permission = StaffPermissions::screen($r->path());
            if ($permission) abort_unless($u->staffCan($permission), 403);
            // New admin/teaching screens fail closed until explicitly registered.
            elseif ($r->is('admin', 'admin/*', 'teaching', 'teaching/*')) abort(403);
        }
        return $next($r);
    }
}
