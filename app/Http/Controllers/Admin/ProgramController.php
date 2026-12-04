<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProgramState;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Department;
use App\Models\Program;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProgramController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = \App\Services\WorkspaceFilters::normalize($request->validate(\App\Services\WorkspaceFilters::rules('courses')), 'courses');

        $programs = Program::query()
            ->with('department', 'category')
            ->withCount('cohorts', 'lessons')->withCount(['lessons as published_lessons_count' => fn ($q) => $q->where('status', 'published')])
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('code', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")))
            ->when($filters['department'] ?? null, fn ($q, $id) => $q->where('department_id', $id))
            ->when($filters['state'] ?? null, fn ($q, $state) => $q->where('state', $state))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when($filters['membership'] ?? null, fn ($q, $tier) => $tier === 'none' ? $q->whereNull('membership_tier') : $q->where('membership_tier', $tier))
            ->when($filters['readiness'] ?? null, fn ($q, $value) => app(\App\Services\CourseReadiness::class)->filter($q, $value))
            ->orderBy('department_id')->orderBy('code')
            ->paginate(20)->withQueryString()
            ->through(fn (Program $p) => [
                'id' => $p->id,
                'code' => $p->code,
                'title' => $p->title,
                'department' => $p->department->name,
                'level' => $p->level,
                'age_range' => $p->age_range,
                'sessions_count' => $p->sessions_count,
                'state' => $p->state->value,
                'builder_managed' => $p->builder_managed,
                'cohorts_count' => $p->cohorts_count,
                'lessons_count' => $p->lessons_count, 'category' => $p->category ? $this->categoryName($p->category) : null,
                'membership_tier' => $p->membership_tier,
                'readiness' => app(\App\Services\CourseReadiness::class)->for($p),
            ]);

        return Inertia::render('Admin/Programs/Index', [
            'programs' => $programs,
            'filters' => ['q' => $filters['q'] ?? '', 'department' => $filters['department'] ?? null, 'state' => $filters['state'] ?? null, 'category' => $filters['category'] ?? null, 'membership' => $filters['membership'] ?? null, 'readiness' => $filters['readiness'] ?? null],
            'departments' => Department::orderBy('sort')->get()->map(fn ($d) => ['id' => $d->id, 'name' => $d->name]),
            'membership_plans' => collect(config('memberships.plans'))->map(fn ($p, $key) => ['tier' => $p['tier'], 'name' => __('membership.'.$key), 'price_cents' => $p['price_cents']])->values(),
            'states' => ProgramState::values(),
            'categories' => Category::orderBy('position')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $this->categoryName($c), 'active' => $c->active]),
            'overview' => ['total' => Program::count(), 'draft' => Program::where('state', 'draft')->count(), 'open' => Program::where('state', 'registration_open')->count(), 'review' => Program::where('state', 'in_review')->count()],
        ]);
    }

    public function show(Program $program): Response
    {
        $program->load(['department', 'plans', 'cohorts' => fn ($q) => $q->with('teacher:id,name')->withCount('sessions')->latest('start_date')]);

        return Inertia::render('Admin/Programs/Show', [
            'program' => [
                'id' => $program->id,
                'code' => $program->code,
                'titles' => $program->getTranslations('title'),
                'descriptions' => $program->getTranslations('description'),
                'department' => $program->department->name,
                'level' => $program->level,
                'age_range' => $program->age_range,
                'sessions_count' => $program->sessions_count,
                'minutes_per_session' => $program->minutes_per_session,
                'weeks' => $program->weeks,
                'prerequisites' => $program->prerequisites ?? [],
                'state' => $program->state->value,
                'builder_managed' => $program->builder_managed,
                'membership_tier' => $program->membership_tier, 'category_id' => $program->category_id, 'has_cover' => filled($program->cover_path),
                'next_states' => array_map(fn ($s) => $s->value, $program->state->next()),
                'waitlist_only' => $program->waitlist_only,
                'units' => $program->content['units'] ?? [],
            ],
            'membership_plans' => collect(config('memberships.plans'))->map(fn ($p, $key) => ['tier' => $p['tier'], 'name' => __('membership.'.$key), 'price_cents' => $p['price_cents']])->values(),
            'plans' => $program->plans->map(fn ($p) => [
                'id' => $p->id, 'names' => $p->getTranslations('name'), 'price_cents' => $p->price_cents,
                'sessions_per_month' => $p->sessions_per_month, 'group_size' => $p->group_size, 'active' => $p->active,
            ]),
            'categories' => Category::where('active', true)->orderBy('position')->get()->map(fn ($c) => ['id' => $c->id, 'name' => $this->categoryName($c), 'active' => $c->active]),
            'readiness' => app(\App\Services\CourseReadiness::class)->for($program),
            'cohorts' => $program->cohorts->map(fn ($c) => [
                'id' => $c->id,
                'plan_id' => $c->plan_id,
                'name' => $c->name,
                'teacher' => $c->teacher?->name,
                'capacity' => $c->capacity,
                'seats_taken' => $c->seatsTaken(),
                'start_date' => $c->start_date->format('Y-m-d'),
                'status' => $c->status,
                'sessions_count' => $c->sessions_count,
            ]),
            'teachers' => User::role(Role::Teacher->value)->where('status', 'approved')->orderBy('name')->get(['id', 'name']),
            'timezones' => ['Europe/Paris', 'Europe/London', 'Africa/Cairo', 'Asia/Riyadh', 'Asia/Dubai', 'America/Toronto', 'UTC'],
        ]);
    }

    private function categoryName(Category $category): string
    {
        // Staff still need to identify an existing category when its current-language label is missing.
        return $category->name
            ?: $category->getTranslation('name', 'en', false)
            ?: collect($category->getTranslations('name'))->first(fn ($name) => filled($name), '');
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        abort_if($program->builder_managed, 409, __('redesign.builder_required'));
        $data = $request->validate([
            'titles.ar' => [$program->programme_type?'nullable':'required', 'string', 'max:255'],
            'titles.en' => ['nullable', 'string', 'max:255'],
            'titles.fr' => ['nullable', 'string', 'max:255'],
            'descriptions.ar' => ['nullable', 'string', 'max:20000'],
            'descriptions.en' => ['nullable', 'string', 'max:20000'],
            'descriptions.fr' => ['nullable', 'string', 'max:20000'],
            'waitlist_only' => ['boolean'],
        ]);

        $program->setTranslations('title', array_filter($data['titles'], fn ($v) => filled($v)));
        $program->setTranslations('description', array_filter($data['descriptions'] ?? [], fn ($v) => filled($v)));
        $program->waitlist_only = $data['waitlist_only'] ?? false;
        $program->save();

        activity('programs')->causedBy($request->user())->performedOn($program)->event('program.updated')->log('program.updated');

        return back()->with('status', 'saved');
    }

    public function transition(Request $request, Program $program): RedirectResponse
    {
        abort_if($program->builder_managed, 409, __('redesign.builder_required'));
        $data = $request->validate(['state' => ['required', Rule::in(ProgramState::values())]]);

        $from = $program->state->value;
        try {
            $program->transitionTo(ProgramState::from($data['state']));
        } catch (\DomainException) {
            throw ValidationException::withMessages(['state' => __('enrollment.bad_transition')]);
        }

        activity('programs')->causedBy($request->user())->performedOn($program)
            ->withProperties(['from' => $from, 'to' => $data['state']])->event('program.state')->log('program.state');

        return back()->with('status', 'saved');
    }
}
