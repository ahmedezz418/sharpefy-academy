<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Middleware\SetLocale;
use App\Support\Portal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PortalController extends Controller
{
    /** The same sign-in screen, three entry points. */
    public function login(string $portal): Response
    {
        return Inertia::render('Auth/Login', ['portal' => Portal::normalize($portal)]);
    }

    /** Sends a signed-in person to the dashboard that matches their role. */
    public function dashboard(Request $request): RedirectResponse
    {
        $role = Role::tryFrom((string) $request->user()->role);

        if (\App\Support\StaffPermissions::custom($request->user())) return redirect('/account/security');

        return redirect($role?->home() ?? '/login');
    }

    public function locale(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'in:'.implode(',', app(\App\Services\SiteSettings::class)->publicData()['languages'])]]);

        $request->session()->put('locale', $data['locale']);
        $request->user()?->forceFill(['locale' => $data['locale']])->save();

        return back();
    }
}
