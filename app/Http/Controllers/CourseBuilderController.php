<?php

namespace App\Http\Controllers;

use App\Http\Requests\BuilderLessonRequest;
use App\Http\Requests\CourseBuilderRequest;
use App\Models\Department;
use App\Models\Lesson;
use App\Models\Program;
use App\Models\User;
use App\Services\CourseBuilder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CourseBuilderController extends Controller
{
    public function templates()
    {
        Gate::authorize('create', Program::class);

        return response()->json(['templates' => [['key' => 'blank', 'label_key' => 'redesign.template_blank'], ['key' => 'guided', 'label_key' => 'redesign.template_guided']],
            'departments' => Department::orderBy('sort')->get(['id', 'name']),
            'teachers' => User::role('teacher')->where('status', 'approved')->orderBy('name')->get(['id', 'name']),
            'timezones' => \DateTimeZone::listIdentifiers()]);
    }

    public function store(CourseBuilderRequest $request, CourseBuilder $builder)
    {
        $data = $request->validated();

        return response()->json($builder->data($builder->create($request->user(), $data['department_id'], $data['template'] ?? 'blank')), 201);
    }

    public function show(Program $program, CourseBuilder $builder)
    {
        Gate::authorize('view', $program);

        return response()->json($builder->data($program));
    }

    public function autosave(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->autosave($request->user(), $program, $request->validated())));
    }

    public function structure(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->structure($request->user(), $program, $request->validated())));
    }

    public function lesson(BuilderLessonRequest $request, Program $program, CourseBuilder $builder, ?Lesson $lesson = null)
    {
        return response()->json($builder->data($builder->lesson($request->user(), $program, $request->validated(), $lesson, $request->file('upload'))));
    }

    public function cover(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->cover($request->user(), $program, $request->integer('revision'), $request->file('upload'))));
    }

    public function coverFile(Program $program)
    {
        Gate::authorize('view', $program);
        abort_unless($program->cover_path && Storage::disk('learning')->exists($program->cover_path), 404);

        return response()->file(Storage::disk('learning')->path($program->cover_path), ['Cache-Control' => 'no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function duplicate(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->duplicate($request->user(), $program)), 201);
    }

    public function transition(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->transition($request->user(), $program, $request->integer('revision'), $request->validated('action'))));
    }

    public function preview(Program $program, CourseBuilder $builder)
    {
        Gate::authorize('view', $program);

        return response()->json($builder->preview($program));
    }

    public function schedule(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->schedule($request->user(), $program, $request->validated())));
    }

    public function pricing(CourseBuilderRequest $request, Program $program, CourseBuilder $builder)
    {
        return response()->json($builder->data($builder->pricing($request->user(), $program, $request->validated())));
    }
}
