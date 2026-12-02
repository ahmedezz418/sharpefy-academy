<?php

namespace App\Http\Controllers;

use App\Assistant\AssistantManager;
use App\Http\Requests\AssistantRequest;
use App\Models\AssistantConversation;
use App\Services\AssistantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AssistantController extends Controller
{
    private function authorizeActor(Request $request): void
    {
        abort_if($request->session()->has('impersonator_id'), 403);
        Gate::authorize('create', AssistantConversation::class);
    }

    public function index(Request $request, AssistantManager $manager, AssistantService $service)
    {
        $this->authorizeActor($request);

        return response()->json(['available' => $manager->available(), 'consented' => $service->consented($request->user()), 'consent_version' => config('assistant.consent_version'),
            'tools' => ['explain_screen', 'find_setting', ...($request->user()->isStaff() || $request->user()->hasRole('teacher') ? ['draft_description', 'translate_draft'] : [])],
            'conversations' => AssistantConversation::where('user_id', $request->user()->id)->where('role', $request->user()->role)->latest('id')->limit(20)->get(['id', 'created_at', 'updated_at'])]);
    }

    public function consent(AssistantRequest $request, AssistantService $service)
    {
        $service->consent($request->user(), $request->boolean('accepted'));

        return response()->json(['consented' => $service->consented($request->user())]);
    }

    public function show(Request $request, AssistantConversation $conversation)
    {
        $this->authorizeActor($request);
        Gate::authorize('view', $conversation);

        return response()->json(['id' => $conversation->id, 'turns' => $conversation->turns ?? []]);
    }

    public function stream(AssistantRequest $request, AssistantService $service)
    {
        // Validate/authorize/reserve first: failures are normal HTTP errors, never half-open 200 streams.
        $result = $service->respond($request->user(), $request->validated());

        return response()->stream(function () use ($result) {
            foreach ($result['chunks'] as $chunk) {
                echo 'event: delta'."\n".'data: '.json_encode(['text' => $chunk], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR)."\n\n";
            }
            echo 'event: done'."\n".'data: '.json_encode(['conversation_id' => $result['conversation_id'], 'needs_review' => true], JSON_THROW_ON_ERROR)."\n\n";
        }, 200, ['Content-Type' => 'text/event-stream', 'Cache-Control' => 'no-store', 'X-Accel-Buffering' => 'no']);
    }
}
