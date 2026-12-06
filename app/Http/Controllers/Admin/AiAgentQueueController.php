<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAgentConfig;
use App\Models\AiAgentReview;
use App\Services\AiAgentReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class AiAgentQueueController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();
        $agentFilter = $request->string('agent')->toString();
        $query = AiAgentReview::query()
            ->with(['learner:id,name', 'reviewer:id,name'])
            ->orderByRaw("CASE WHEN status IN ('escalated_human', 'pending_review') THEN 0 ELSE 1 END")
            ->orderBy('due_at');

        if (in_array($status, ['pending_review', 'escalated_human', 'approved_sent', 'rejected'], true)) {
            $query->where('status', $status);
        }
        if ($agentFilter !== '') {
            $query->where('agent_name', $agentFilter);
        }

        $items = $query->limit(60)->get()->map(fn (AiAgentReview $r) => [
            'id' => $r->id,
            'agent_name' => $r->agent_name,
            'learner_name' => $r->learner?->name ?? 'Learner',
            'attachment_url' => ($brief=\App\Models\MiniBrief::where('ai_agent_review_id',$r->id)->whereNotNull('attachment')->first()) ? '/admin/academy-launch/briefs/'.$brief->id.'/image' : null,
            'submission_summary' => $r->submission_summary,
            'ai_draft' => $r->ai_draft,
            'final_reply' => $r->final_reply,
            'status' => $r->status,
            'escalation_reason' => $r->escalation_reason,
            'hours_elapsed' => $r->hoursElapsed(),
            'red_alert' => $r->isRedAlert(),
            'due_at' => $r->due_at?->toIso8601String(),
            'created_at' => $r->created_at?->toIso8601String(),
            'reviewer_name' => $r->reviewer?->name,
            'sent_at' => $r->sent_at?->toIso8601String(),
        ]);

        $open = AiAgentReview::whereIn('status', ['pending_review', 'escalated_human'])->get();

        $agentConfigs = Schema::hasTable('ai_agent_configs')
            ? AiAgentConfig::orderBy('id')->get()
            : collect();

        return Inertia::render('Admin/AiAgentQueue', [
            'items' => $items,
            'filter' => $status ?: 'all',
            'agentFilter' => $agentFilter,
            'claudeConfigured' => ! empty(config('services.academy_claude.key')) && !empty(config('services.academy_claude.model')),
            'agents' => AiAgentReviewService::AGENTS,
            'agentConfigs' => $agentConfigs,
            'summary' => [
                'pending' => $open->where('status', 'pending_review')->count(),
                'escalated' => $open->where('status', 'escalated_human')->count(),
                'red_alerts' => $open->filter(fn ($r) => $r->isRedAlert())->count(),
                'sent' => AiAgentReview::where('status', 'approved_sent')->count(),
            ],
        ]);
    }

    public function updateAgent(Request $request, AiAgentConfig $agent): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'auto_send_simple' => ['required', 'boolean'],
            'system_prompt' => ['required', 'string', 'min:20', 'max:12000'],
        ]);

        $agent->update($data);

        return back()->with('status', "{$agent->name} · Agent IA configuration updated.");
    }

    public function approve(Request $request, AiAgentReview $review, AiAgentReviewService $service): RedirectResponse
    {
        $data = $request->validate([
            'final_reply' => ['required', 'string', 'min:5', 'max:10000'],
        ]);

        \Illuminate\Support\Facades\DB::transaction(function()use($review,$request,$data,$service){
            $locked=AiAgentReview::whereKey($review->id)->lockForUpdate()->firstOrFail();
            $service->approveAndSend($locked,$request->user(),$data['final_reply']);
        });

        return back()->with('status', 'AI Agent reply approved and sent to learner.');
    }

    public function escalate(Request $request, AiAgentReview $review): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'in:billing_money,account_issue,possible_minor'],
        ]);

        $review->forceFill([
            'status' => 'escalated_human',
            'escalation_reason' => $data['reason'],
            'ai_draft' => null,
        ])->save();

        return back()->with('status', 'Escalated directly to the human team.');
    }

    public function testDraft(Request $request, AiAgentReviewService $service): RedirectResponse
    {
        $data = $request->validate([
            'agent_name' => ['required', 'string', 'max:40'],
            'submission' => ['required', 'string', 'min:5', 'max:4000'],
        ]);

        $service->enqueueSubmission($request->user(), $data['agent_name'], $data['submission']);

        return back()->with('status', 'Submission processed into the 48h Admin Review Queue.');
    }
}
