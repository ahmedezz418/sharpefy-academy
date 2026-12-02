<?php

namespace App\Services;

use App\Models\{Category, Program, User, WorkspaceBulkReview};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkspaceBulkActions
{
    public function preview(User $actor, array $data): array
    {
        WorkspaceFilters::authorize($actor, $data['scope']);
        $records = $this->records($data);
        $this->validateTargets($actor, $data, $records);
        // Retain short-lived reviews only; used tokens still fail closed after deletion.
        WorkspaceBulkReview::where('expires_at', '<', now()->subDay())->delete();
        $review = WorkspaceBulkReview::create([
            'id' => (string) Str::uuid(), 'user_id' => $actor->id, 'payload' => $data,
            'fingerprint' => $this->fingerprint($records, $data['scope']), 'expires_at' => now()->addMinutes(10),
        ]);
        return ['review_id' => $review->id, 'expires_at' => $review->expires_at->toIso8601String(),
            'action' => $data['action'], 'scope' => $data['scope'],
            'value_label' => $this->valueLabel($data),
            'items' => $records->map(fn ($r) => ['id' => $r->id, 'name' => $data['scope'] === 'users' ? $r->name : $r->title])->values()];
    }
    public function apply(User $actor, string $id): int
    {
        return DB::transaction(function () use ($actor, $id) {
            $review = WorkspaceBulkReview::whereKey($id)->where('user_id', $actor->id)->lockForUpdate()->firstOrFail();
            abort_if($review->used_at || $review->expires_at->isPast(), 409, __('ops.review_expired'));
            $data = $review->payload;
            WorkspaceFilters::authorize($actor, $data['scope']);
            $records = $this->records($data, true);
            $this->validateTargets($actor, $data, $records);
            abort_unless(hash_equals($review->fingerprint, $this->fingerprint($records, $data['scope'])), 409, __('ops.review_changed'));
            foreach ($records as $record) {
                if ($data['scope'] === 'users') {
                    $record->forceFill(['status' => 'approved', 'approved_at' => now(), 'approved_by' => $actor->id, 'rejection_reason' => null])->save();
                    $event = 'user.approved';
                } else {
                    if ($record->builder_managed) $record->builder_revision++;
                    $record->forceFill([$data['action'] === 'category' ? 'category_id' : 'membership_tier' => $data['value'] ?? null])->save();
                    $event = 'workspace.bulk.'.$data['action'];
                }
                activity('workspace')->causedBy($actor)->performedOn($record)->event($event)
                    ->withProperties(['review_id' => $review->id])->log($event);
            }
            $review->forceFill(['used_at' => now()])->save();
            return $records->count();
        });
    }
    private function records(array $data, bool $lock = false)
    {
        $model = $data['scope'] === 'users' ? User::class : Program::class;
        $query = $model::whereIn('id', $data['ids'])->orderBy('id');
        if ($lock) $query->lockForUpdate();
        $rows = $query->get();
        abort_unless($rows->count() === count($data['ids']), 404);
        if ($data['scope'] === 'users') $rows->load('roles');
        return $rows;
    }
    private function validateTargets(User $actor, array $data, $records): void
    {
        foreach ($records as $record) {
            abort_unless($actor->can($data['scope'] === 'users' ? 'manage' : 'update', $record), 403);
            if ($data['scope'] === 'users') {
                abort_unless($data['action'] === 'approve' && $record->status === 'pending'
                    && $record->hasAnyRole(['student', 'teacher', 'guardian']) && ! $record->isStaff(), 422, __('ops.approval_pending_only'));
            } elseif ($data['action'] === 'category' && $record->builder_managed) {
                abort_unless($record->state === \App\Enums\ProgramState::Draft, 422, __('redesign.draft_only'));
            }
        }
        if ($data['scope'] === 'courses') {
            abort_unless(in_array($data['action'], ['category', 'membership'], true), 422);
            if ($data['action'] === 'category' && isset($data['value'])) {
                abort_unless(Category::whereKey($data['value'])->where('active', true)->lockForUpdate()->first(['id']), 422, __('ops.category_unavailable'));
            }
            if ($data['action'] === 'membership' && isset($data['value'])) {
                abort_unless(in_array((int) $data['value'], [1, 2, 3], true), 422);
            }
        }
    }
    private function fingerprint($records, string $scope): string
    {
        return hash('sha256', json_encode($records->map(fn ($r) => $scope === 'users'
            ? [$r->id, $r->name, $r->status, $r->roles->pluck('name')->sort()->values(), (string) $r->updated_at]
            : [$r->id, $r->getTranslations('title'), $r->category_id, $r->membership_tier, $r->state->value, $r->builder_revision, (string) $r->updated_at])->all()));
    }
    private function valueLabel(array $data): string
    {
        if ($data['action'] === 'approve') return __('ops.approve_selected');
        if (! isset($data['value'])) return __('ops.remove_assignment');
        if ($data['action'] === 'category') return Category::findOrFail($data['value'])->name;
        $key = collect(config('memberships.plans'))->search(fn ($p) => $p['tier'] === (int) $data['value']);
        return __('membership.'.$key);
    }
}
