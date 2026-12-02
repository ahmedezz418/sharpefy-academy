<?php

namespace App\Http\Responses;

use App\Support\Portal;
use Laravel\Fortify\Contracts\LogoutResponse as Contract;

class LogoutResponse implements Contract
{
    public function toResponse($request)
    {
        return redirect(Portal::loginPath(Portal::normalize($request->input('portal'))));
    }
}
