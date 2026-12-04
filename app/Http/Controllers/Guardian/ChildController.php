<?php

namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ChildService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class ChildController extends Controller
{
    public const AGE_GROUPS = ['15-17'];

    public function index(Request $request): Response
    {
        return Inertia::render('Guardian/Children', [
            'children' => $request->user()->children()
                ->select('id', 'name', 'username', 'age_group', 'status', 'created_at')
                ->orderBy('name')->get(),
            'ageGroups' => self::AGE_GROUPS,
            'policyVersion' => config('privacy.policy_version'),
            'policyReady' => config('privacy.policy_approved'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Usernames are case-insensitive: "Little.One" and "little.one" are the same person.
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            // Same alphabet as a handle; unique across the whole platform.
            'username' => ['required', 'string', 'min:4', 'max:32', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')],
            'age_group' => ['required', Rule::in(self::AGE_GROUPS)],
            'password' => ['required', Password::min(8)],
            'policy_version' => ['required', 'string', 'max:100'],
            'accept_consent' => ['accepted'],
        ]);

        app(ChildService::class)->create($request->user(), $data);

        return back()->with('status', 'child_created');
    }

    public function destroy(Request $request, User $child): RedirectResponse
    {
        abort_unless($child->guardian_id === $request->user()->id, 403);

        $child->delete();

        return back()->with('status', 'saved');
    }
    public function confirm(Request $request,User $child): RedirectResponse {
        abort_unless(config('academy.juniors_ready')&&$child->guardian_id===$request->user()->id&&$child->age_group==='15-17',403);
        app(\App\Services\PrivacyConsent::class)->validate($request->string('version')->toString());
        if($child->status==='pending') {
            $child->forceFill(['status'=>'approved','approved_at'=>now()])->save();
            app(\App\Services\PrivacyConsent::class)->record($request->user(),$child,'guardian_child');
        }
        return redirect('/guardian/children')->with('status','saved');
    }
}
