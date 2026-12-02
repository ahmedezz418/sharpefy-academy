<?php

namespace App\Services;

use App\Assistant\AssistantManager;
use App\Assistant\Redactor;
use App\Models\AssistantConversation;
use App\Models\ConsentRecord;
use App\Models\User;
use App\Navigation\Navigation;
use App\Translation\TranslationDrafter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AssistantService
{
    public function consented(User $user): bool
    {
        $consent = ConsentRecord::where('user_id', $user->id)->where('purpose', 'assistant')->latest('id')->first();

        return $consent && $consent->accepted && $consent->policy_version === config('assistant.consent_version');
    }

    public function consent(User $user, bool $accepted): void
    {
        Gate::forUser($user)->authorize('create', AssistantConversation::class);
        DB::transaction(function () use ($user, $accepted) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            ConsentRecord::create(['user_id' => $user->id, 'purpose' => 'assistant', 'policy_version' => config('assistant.consent_version'), 'accepted' => $accepted]);
            if (! $accepted) {
                AssistantConversation::where('user_id', $user->id)->delete();
            }
            activity('assistant')->causedBy($user)->event($accepted ? 'assistant.consent' : 'assistant.revoked')->log('assistant.consent');
        });
    }

    public function respond(User $user, array $data): array
    {
        Gate::forUser($user)->authorize('create', AssistantConversation::class);
        $manager = app(AssistantManager::class);
        $driver = $manager->driver();
        abort_unless($this->consented($user), 403, __('redesign.consent_required'));
        $key = 'assistant:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($key, 10), 429);
        RateLimiter::hit($key, 60);
        $tool = $data['tool'];
        if (in_array($tool, ['draft_description', 'translate_draft'])) {
            abort_unless($user->isStaff() || $user->hasRole('teacher'), 403);
        }
        $conversation = isset($data['conversation_id']) ? AssistantConversation::findOrFail($data['conversation_id']) : null;
        if ($conversation) {
            Gate::forUser($user)->authorize('update', $conversation);
        }
        $text = app(Redactor::class)->text($data['text'] ?? '', $user);
        if (in_array($tool, ['draft_description', 'translate_draft']) && $text === '') {
            throw ValidationException::withMessages(['text' => __('redesign.required')]);
        }
        // Tools use navigation metadata or caller-authored draft text ONLY. No model lookup tool exists.
        $items = collect(app(Navigation::class)->for($user))->pluck('items')->flatten(1);
        $result = match ($tool) {
            'explain_screen' => $items->firstWhere('key', $data['screen'] ?? '')['label'] ?? __('redesign.screen_help'),
            'find_setting' => $items->filter(fn ($item) => $text === '' || mb_stripos(implode(' ', $item['keywords']), $text) !== false)->take(8)->map(fn ($item) => $item['label'].' '.$item['href'])->implode("\n"),
            'draft_description' => __('redesign.draft_prefix').' '.$text,
            'translate_draft' => $text,
        };
        $reservation = (int) config('assistant.request_reservation_cents');
        $cap = (int) config('assistant.monthly_cap_cents');
        abort_unless($reservation > 0 && $reservation <= $cap, 429, __('redesign.cap_reached'));
        // Reserve before ANY provider (including translation). All users share one locked monthly cap.
        $conversation = DB::transaction(function () use ($user, $conversation, $reservation, $cap) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->consented($user), 403, __('redesign.consent_required'));
            $month = now()->format('Y-m');
            DB::table('assistant_budgets')->insertOrIgnore(['month' => $month, 'reserved_cents' => 0]);
            $budget = DB::table('assistant_budgets')->where('month', $month)->lockForUpdate()->first();
            abort_if($budget->reserved_cents + $reservation > $cap, 429, __('redesign.cap_reached'));
            DB::table('assistant_budgets')->where('month', $month)->increment('reserved_cents', $reservation);

            $current = $conversation ?? AssistantConversation::create(['user_id' => $user->id, 'role' => $user->role, 'provider' => config('assistant.provider')]);
            activity('assistant')->causedBy($user)->performedOn($current)->event('assistant.reserved')->withProperties(['reserved_cents' => $reservation, 'month' => $month])->log('assistant.reserved');

            return $current;
        });
        // No HTTP happens with the built-in fake. Future providers require explicit owner approval and a bounded-cost adapter.
        if ($tool === 'translate_draft') {
            abort_unless(config('translation.enabled'), 503, __('redesign.translation_off'));
            $result = app(TranslationDrafter::class)->draft($text, $data['source_locale'], $data['target_locale']);
        }
        $output = '';
        $length = 0;
        foreach ($driver->stream(['tool' => $tool, 'result' => $result, 'locale' => app()->getLocale()]) as $chunk) {
            if (! is_string($chunk) || ($length += mb_strlen($chunk)) > 8000) {
                throw new \RuntimeException('Assistant output exceeds safe limit.');
            }
            $output .= $chunk;
        }
        // Redact the complete output before framing: identifiers may span provider chunk boundaries.
        $chunks = mb_str_split(app(Redactor::class)->text($output, $user), 80);
        DB::transaction(function () use ($user, $conversation, $tool, $text, $chunks) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->consented($user), 403);
            $current = AssistantConversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('update', $current);
            $turns = $current->turns ?? [];
            abort_if(count($turns) >= 40, 422, __('redesign.conversation_full'));
            $current->turns = [...$turns, ['tool' => $tool, 'input' => $text, 'output' => implode('', $chunks), 'needs_review' => true]];
            $current->save();
            // Audit metadata only, never prompt/output, names, tokens or keys.
            activity('assistant')->causedBy($user)->performedOn($current)->event('assistant.response')->withProperties(['tool' => $tool, 'provider' => $current->provider])->log('assistant.response');
        });

        return ['conversation_id' => $conversation->id, 'chunks' => $chunks, 'needs_review' => true];
    }
}
