<?php

namespace App\Http\Responses;

use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\Contracts\RegisterResponse as Contract;

/** A new account is not usable until approved: sign out and explain. */
class RegisterResponse implements Contract
{
    public function toResponse($request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'registered');
    }
}
