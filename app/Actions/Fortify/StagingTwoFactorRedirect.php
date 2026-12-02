<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;

class StagingTwoFactorRedirect extends RedirectIfTwoFactorAuthenticatable
{
    public function handle($request, $next)
    {
        if (app()->environment('staging') && config('fortify.staging_skip_two_factor')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
