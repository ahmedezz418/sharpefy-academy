<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverMiniBrief;
use App\Models\MiniBrief;
use App\Services\AiAgentReviewService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MiniBriefController extends Controller
{
    public function store(Request $r, string $locale)
    {
        $d = $r->validate(['hub' => ['required', Rule::in(array_keys(config('mini-briefs')))], 'first_name' => 'required|string|max:100', 'email' => 'required|email:rfc|max:255', 'consent' => 'accepted', 'adult_or_parent' => 'accepted', 'website' => 'nullable|max:0']);
        $token = Str::random(64);
        $brief = MiniBrief::create(['hub' => $d['hub'], 'first_name' => $d['first_name'], 'email' => $d['email'], 'locale' => $locale, 'consented_at' => now(), 'token_hash' => hash('sha256', $token), 'access_url' => 'pending']);
        $url = URL::temporarySignedRoute('academy.brief', now()->addDays(30), ['locale' => $locale, 'brief' => $brief->id, 'token' => $token]);
        $brief->update(['access_url' => $url]);
        DeliverMiniBrief::dispatch($brief->id)->afterCommit();

        return redirect($url);
    }

    private function owned(MiniBrief $brief, Request $r): void
    {
        abort_unless(hash_equals($brief->token_hash, hash('sha256', (string) $r->query('token'))), 404);
    }

    public function show(Request $r, string $locale, MiniBrief $brief)
    {
        $this->owned($brief, $r);

        return response()->view('academy.brief', ['title' => __('academy.brief_title'), 'description' => __('academy.brief_intro'), 'brief' => $brief, 'definition' => config('mini-briefs.'.$brief->hub), 'publicPath' => 'mini-briefs', 'noindex' => true])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function submit(Request $r, string $locale, MiniBrief $brief, AiAgentReviewService $service)
    {
        $this->owned($brief, $r);
        $d = $r->validate(['submission' => 'required|string|max:10000', 'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096']);
        $path = $r->file('image')?->store('mini-briefs', 'learning');
        try {
            DB::transaction(function () use ($brief, $d, $path, $service) {
                $locked = MiniBrief::whereKey($brief->id)->lockForUpdate()->firstOrFail();
                abort_if($locked->submitted_at, 409);
                $review = $service->enqueueSubmission(null, config('mini-briefs.'.$brief->hub.'.agent'), $d['submission']);
                $locked->update(['submission' => $d['submission'], 'attachment' => $path, 'submitted_at' => now(), 'ai_agent_review_id' => $review->id]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('learning')->delete($path);
            } throw $e;
        }

        return back()->with('status', __('academy.received'));
    }

    public function image(Request $r, MiniBrief $brief)
    {
        abort_unless($r->user()?->staffCan('courses.manage'), 403);
        abort_unless($brief->attachment, 404);

        return response()->file(Storage::disk('learning')->path($brief->attachment), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox; default-src 'none'"]);
    }
}
