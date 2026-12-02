<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\{SafeCsv, StaffPermissions};
use App\Services\{PlatformReports, StaffRoles, UserCsvTransfer};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;

class PlatformOperationsController extends Controller
{
    public function reports(Request $r, PlatformReports $s) {
        abort_unless($r->user()->staffCan('reports.view'), 403);
        if (! $r->hasAny(['from', 'to'])) $r->merge(['from' => now('UTC')->startOfMonth()->toDateString(), 'to' => now('UTC')->toDateString()]);
        $from = $r->validate(['from' => ['required', 'date_format:Y-m-d']])['from'];
        $d = $r->validate(['from' => ['required', 'date_format:Y-m-d'], 'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.\Carbon\Carbon::parse($from, 'UTC')->addYear()->toDateString()], 'category_id' => ['nullable', 'integer', 'exists:categories,id'], 'format' => ['nullable', Rule::in(['json', 'csv'])]]);
        $data = $s->data($d);
        if (($d['format'] ?? '') !== 'csv') return \App\Support\AdminScreen::respond($r, 'Reports', $data, ['view' => true, 'export' => $r->user()->staffCan('reports.view')]);
        $rows = collect($data)->filter(fn ($v) => ! is_array($v))->map(fn ($v, $k) => [$k, $v])->values()->all();
        foreach ($data['enrolment_statuses'] as $k => $v) $rows[] = ['enrolment_'.$k, $v];
        foreach ($data['teacher_load'] as $t) { $rows[] = ['teacher_'.$t['teacher_id'].'_sessions', $t['sessions']]; $rows[] = ['teacher_'.$t['teacher_id'].'_minutes', $t['minutes']]; }
        return SafeCsv::download('reports.csv', ['metric', 'value'], $rows);
    }
    public function audit(Request $r) {
        $this->authorize('viewAny', Activity::class);
        $d = $r->validate(['event' => ['nullable', 'string', 'max:80'], 'log' => ['nullable', 'string', 'max:80'], 'actor_id' => ['nullable', 'integer', 'min:1'], 'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'], 'page' => ['nullable', 'integer', 'between:1,10000'], 'format' => ['nullable', Rule::in(['json', 'csv'])]]);
        // No description or arbitrary properties: old log entries can contain secrets and private notes.
        $q = Activity::select(['id', 'log_name', 'event', 'subject_type', 'subject_id', 'causer_type', 'causer_id', 'created_at'])
            ->when($d['event'] ?? null, fn ($q, $v) => $q->where('event', $v))->when($d['log'] ?? null, fn ($q, $v) => $q->where('log_name', $v))
            ->when($d['actor_id'] ?? null, fn ($q, $v) => $q->where('causer_type', User::class)->where('causer_id', $v))
            ->when($d['from'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))->when($d['to'] ?? null, fn ($q, $v) => $q->where('created_at', '<', \Carbon\Carbon::parse($v)->addDay()))->latest('id');
        if (($d['format'] ?? '') === 'csv') return SafeCsv::download('audit.csv', ['id', 'log', 'event', 'subject_type', 'subject_id', 'actor_type', 'actor_id', 'date'], (clone $q)->limit(5000)->cursor()->map(fn ($a) => array_values($a->getAttributes())));
        return \App\Support\AdminScreen::respond($r, 'Audit', $q->paginate(25), ['view' => true, 'export' => $r->user()->can('viewAny', Activity::class)]);
    }
    public function roles(Request $r, StaffRoles $s) {
        $this->authorize('manage', Role::class); $s->registry();
        $allowed = $r->user()->can('manage', Role::class);
        return \App\Support\AdminScreen::respond($r, 'Roles', ['permissions' => StaffPermissions::ALL, 'roles' => Role::with('permissions:id,name')->orderBy('id')->get(['id', 'name']), 'screens' => StaffPermissions::SCREENS], ['create' => $allowed, 'update' => $allowed, 'assign' => $allowed]);
    }
    public function saveRole(Request $r, StaffRoles $s, ?Role $role = null) {
        $this->authorize('manage', Role::class);
        $d = $r->validate(['name' => [$role ? 'sometimes' : 'required', 'string', 'regex:/^staff_[a-z][a-z0-9_]{1,40}$/'], 'permissions' => ['present', 'array', 'max:'.count(StaffPermissions::ALL)], 'permissions.*' => ['required', 'distinct', Rule::in(StaffPermissions::ALL)]]);
        return response()->json($s->save($r->user(), $d, $role)->load('permissions:id,name'), $role ? 200 : 201);
    }
    public function assignRole(Request $r, User $user, StaffRoles $s) {
        $this->authorize('manage', Role::class); $d = $r->validate(['role_id' => ['required', 'integer', 'exists:roles,id']]); $s->assign($r->user(), $user, Role::findOrFail($d['role_id'])); return response()->json(['assigned' => true]);
    }
    public function importPage(Request $r) {
        abort_unless($r->user()->staffCan('users.transfer'), 403);
        return \App\Support\AdminScreen::respond($r, 'UsersImport', ['columns' => ['name', 'email', 'role', 'locale'], 'roles' => ['student', 'guardian', 'teacher'], 'locales' => ['ar', 'en', 'fr'], 'max_rows' => 200, 'max_characters' => 512000], ['import' => true, 'export' => true]);
    }
    public function importUsers(Request $r, UserCsvTransfer $s) {
        abort_unless($r->user()->staffCan('users.transfer'), 403);
        $d = $r->validate(['csv' => ['required', 'string', 'max:512000'], 'dry_run' => ['required', 'boolean']]); return response()->json($s->import($r->user(), $d['csv'], $d['dry_run']));
    }
    public function exportUsers(Request $r) {
        abort_unless($r->user()->staffCan('users.transfer'), 403);
        $d = $r->validate(['after_id' => ['nullable', 'integer', 'min:0'], 'role' => ['nullable', Rule::in(['student', 'guardian', 'teacher'])]]);
        activity('users')->causedBy($r->user())->event('users.exported')->log('users.exported');
        return SafeCsv::download('users.csv', ['id', 'name', 'email', 'role', 'locale'], User::whereNull('guardian_id')->where('id', '>', $d['after_id'] ?? 0)->when($d['role'] ?? null, fn ($q, $v) => $q->role($v))->with('roles:id,name')->orderBy('id')->limit(5000)->get(['id', 'name', 'email', 'locale'])->map(fn ($u) => [$u->id, $u->name, $u->email, $u->role, $u->locale]));
    }
}
