<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function start(Request $request, User $user): RedirectResponse
    {
        $this->authorize('impersonate', $user);

        // Already inside someone else's account: stop that one first.
        abort_if($request->session()->has('impersonator_id'), 409);

        $actor = $request->user();
        activity('impersonation')->causedBy($actor)->performedOn($user)
            ->event('impersonation.started')->log('impersonation.started');

        $request->session()->put('impersonator_id', $actor->id);
        Auth::guard('web')->login($user);

        return redirect('/dashboard');
    }

    public function stop(Request $request): RedirectResponse
    {
        $actorId = $request->session()->pull('impersonator_id');
        abort_unless($actorId, 403);

        $target = $request->user();
        $actor = User::findOrFail($actorId);

        Auth::guard('web')->login($actor);

        activity('impersonation')->causedBy($actor)->performedOn($target)
            ->event('impersonation.stopped')->log('impersonation.stopped');

        return redirect('/admin/users');
    }
}
