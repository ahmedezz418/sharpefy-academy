<?php

namespace App\Http\Controllers;

use App\Models\{User, WorkspaceSavedView, Program};
use App\Services\{WorkspaceFilters, WorkspaceInsights, WorkspaceBulkActions, UserWorkspace};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Validator, Storage};
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function tasks(Request $r, WorkspaceInsights $insights) { return response()->json($insights->tasks($r->user())); }
    public function profile(Request $r, User $user, UserWorkspace $workspace) { return response()->json($workspace->for($r->user(), $user)); }
    public function week(Request $r, WorkspaceInsights $insights)
    {
        $data = $r->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        return response()->json($insights->week($r->user(), $data['week'] ?? null));
    }
    public function views(Request $r)
    {
        $data = $r->validate(['scope' => ['required', Rule::in(['users', 'courses'])]]);
        WorkspaceFilters::authorize($r->user(), $data['scope']);
        return response()->json(['items' => WorkspaceSavedView::where('user_id', $r->user()->id)->where('scope', $data['scope'])->orderBy('name')->get(['id', 'name', 'filters'])]);
    }
    public function saveView(Request $r)
    {
        $data = $r->validate(['scope' => ['required', Rule::in(['users', 'courses'])], 'name' => ['required', 'string', 'min:2', 'max:60'], 'filters' => ['required', 'array']]);
        WorkspaceFilters::authorize($r->user(), $data['scope']);
        $rules = WorkspaceFilters::rules($data['scope']);
        Validator::make(['filters' => $data['filters']], ['filters' => ['array:'.implode(',', array_keys($rules))]])->validate();
        $filters = WorkspaceFilters::normalize(Validator::make($data['filters'], $rules)->validate(), $data['scope']);
        $view = DB::transaction(function () use ($r, $data, $filters) {
            User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $query = WorkspaceSavedView::where('user_id', $r->user()->id)->where('scope', $data['scope']);
            abort_if((clone $query)->where('name', $data['name'])->exists(), 422, __('ops.view_duplicate'));
            abort_if($query->count() >= 30, 422, __('ops.view_limit'));
            return WorkspaceSavedView::create(['user_id' => $r->user()->id, 'scope' => $data['scope'], 'name' => $data['name'], 'filters' => $filters]);
        });
        return response()->json(['item' => $view->only('id', 'name', 'filters')], 201);
    }
    public function deleteView(Request $r, WorkspaceSavedView $view)
    {
        abort_unless($view->user_id === $r->user()->id, 404);
        WorkspaceFilters::authorize($r->user(), $view->scope);
        $view->delete(); return response()->noContent();
    }
    public function previewBulk(Request $r, WorkspaceBulkActions $bulk)
    {
        $data = $r->validate(['scope' => ['required', Rule::in(['users', 'courses'])], 'ids' => ['required', 'array', 'min:1', 'max:50'],
            'ids.*' => ['required', 'integer', 'distinct', 'min:1'], 'action' => ['required', Rule::in(['approve', 'category', 'membership'])], 'value' => ['nullable', 'integer']]);
        return response()->json($bulk->preview($r->user(), $data));
    }
    public function applyBulk(Request $r, WorkspaceBulkActions $bulk)
    {
        $data = $r->validate(['review_id' => ['required', 'uuid']]);
        return response()->json(['changed' => $bulk->apply($r->user(), $data['review_id'])]);
    }
    public function discovery(Request $r, Program $program)
    {
        $this->authorize('update', $program);
        abort_if($program->builder_managed, 409, __('redesign.builder_required'));
        $data = $r->validate(['category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096']]);
        $path = $r->file('cover')?->store('covers', 'learning');
        try {
            DB::transaction(function () use ($program, $data, $path, $r) {
                $p = Program::whereKey($program->id)->lockForUpdate()->firstOrFail();
                $old = $p->cover_path;
                $p->category_id = $data['category_id'] ?? null;
                if ($path) $p->cover_path = $path;
                $p->save();
                if ($path && $old) DB::afterCommit(fn () => Storage::disk('learning')->delete($old));
                activity('workspace')->causedBy($r->user())->performedOn($p)->event('course.discovery.updated')->log('course.discovery.updated');
            });
        } catch (\Throwable $e) { if ($path) Storage::disk('learning')->delete($path); throw $e; }
        return back()->with('status', 'saved');
    }
}
