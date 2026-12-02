<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourseExtrasRequest;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Program;
use App\Services\CourseBuilder;
use App\Services\CourseParity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CourseParityController extends Controller
{
    public function extras(CourseExtrasRequest $r, Program $program, CourseParity $s, CourseBuilder $b) { return response()->json($b->data($s->extras($r->user(), $program, $r->validated()))); }
    public function attachment(Request $r, Program $program, Lesson $lesson, CourseParity $s, CourseBuilder $b, ?LessonFile $file = null)
    {
        Gate::authorize('update', $program);
        $rules = ['revision' => ['required', 'integer', 'min:0']];
        if (! $file) {
            $source = new \App\Http\Requests\LessonRequest;
            $source->merge(['kind' => $r->input('kind')]);
            $lessonRules = $source->rules();
            $rules += ['kind' => ['required', Rule::in(['file', 'audio', 'video'])], 'upload' => ['required', ...$lessonRules['upload']]];
        }
        $d = $r->validate($rules);
        return response()->json($b->data($s->attachment($r->user(), $program, $lesson, $d['revision'], $r->file('upload'), $file)));
    }
    public function image(Request $r, Program $program, CourseParity $s, CourseBuilder $b)
    {
        Gate::authorize('update', $program);
        $d = $r->validate(['revision' => ['required', 'integer', 'min:0'], 'slot' => ['required', Rule::in(['gallery', 'share_image'])],
            'upload' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096']]);
        return response()->json($b->data($s->image($r->user(), $program, $d['revision'], $d['slot'], $r->file('upload'))));
    }
}
