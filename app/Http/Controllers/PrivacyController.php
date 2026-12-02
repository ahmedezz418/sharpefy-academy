<?php

namespace App\Http\Controllers;

use App\Http\Requests\PrivacyRequestInput;
use App\Models\PrivacyRequest;
use App\Services\PrivacyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PrivacyController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('create', PrivacyRequest::class);
        $user = $request->user();

        return Inertia::render('Account/Privacy', [
            'people' => collect([$user->only(['id', 'name'])])->merge($user->hasRole('guardian') ? $user->children()->get(['id', 'name']) : []),
            'requests' => PrivacyRequest::where('user_id', $user->id)->latest('id')->paginate(15, ['id', 'subject_id', 'kind', 'status', 'expires_at', 'created_at'])->withQueryString(),
        ]);
    }

    public function store(PrivacyRequestInput $request, PrivacyService $privacy)
    {
        $data = $request->validated();
        $privacy->request($request->user(), $data['subject_id'], $data['kind']);

        return back()->with('status', 'privacy_requested');
    }

    public function download(Request $request, PrivacyRequest $privacyRequest)
    {
        $this->authorize('view', $privacyRequest);
        abort_unless($privacyRequest->kind === 'export' && $privacyRequest->status === 'ready', 404);
        abort_unless($privacyRequest->expires_at?->isFuture(), 410);
        abort_unless($privacyRequest->path && Storage::disk('privacy')->exists($privacyRequest->path), 404);

        return Storage::disk('privacy')->download($privacyRequest->path, 'personal-data.zip', ['Cache-Control' => 'private, no-store']);
    }

    public function inbox()
    {
        return Inertia::render('Admin/Privacy', [
            'requests' => PrivacyRequest::where('kind', 'deletion')->latest('id')->paginate(20, ['id', 'user_id', 'subject_id', 'kind', 'status', 'created_at'])->withQueryString(),
        ]);
    }

    public function review(Request $request, PrivacyRequest $privacyRequest, PrivacyService $privacy)
    {
        $this->authorize('review', $privacyRequest);
        $data = $request->validate(['status' => ['required', Rule::in(['reviewing', 'rejected'])]]);
        $privacy->review($privacyRequest, $request->user(), $data['status']);

        return back();
    }
}
