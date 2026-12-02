<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

class StagingTwoFactorRedirect extends RedirectIfTwoFactorAuthenticatable
{
    public function handle($request, $next)
    {
        return $next($request);
    }
}
