<?php

namespace App\Http\Controllers;

use App\Models\{Program, CourseReview, CourseQuestion, SavedCourse};
use App\Services\{CourseCommunity, LearningAccess};
use App\Support\PublicSite;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseCommunityController extends Controller
{
    public function review(Request $r, Program $program, CourseCommunity $s) {
        $this->authorize('create', [CourseReview::class, $program]);
        $d = $r->validate(['rating' => ['required', 'integer', 'between:1,5'], 'body' => ['required', 'string', 'max:2000'], 'status' => ['prohibited']]);
        return response()->json($s->review($r->user(), $program, $d)->only(['id', 'rating', 'body', 'status']), 201);
    }
    public function reviews(Request $r) {
        $this->authorize('viewAny', CourseReview::class);
        $d = $r->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'hidden'])], 'page' => ['nullable', 'integer', 'between:1,10000']]);
        return \App\Support\AdminScreen::respond($r, 'Reviews', CourseReview::when($d['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(20), ['moderate' => $r->user()->can('moderate', new CourseReview)]);
    }
    public function moderate(Request $r, CourseReview $review, CourseCommunity $s) {
        $this->authorize('moderate', $review);
        $d = $r->validate(['action' => ['required', Rule::in(['pending', 'approved', 'hidden'])]]);
        return response()->json($s->moderate($r->user(), $review, $d['action']));
    }
    public function saved(Request $r) {
        $this->authorize('viewAny', SavedCourse::class);
        $r->validate(['page' => ['nullable', 'integer', 'between:1,10000']]);
        return response()->json(PublicSite::programs()->whereIn('id', SavedCourse::where('student_id', $r->user()->id)->select('program_id'))->orderBy('id')->paginate(20)->through(fn ($p) => $p->only(['id', 'slug', 'title', 'summary', 'state'])));
    }
    public function save(Request $r, Program $program, CourseCommunity $s) {
        $d = $r->validate(['saved' => ['required', 'boolean']]); $s->save($r->user(), $program, $d['saved']); return response()->json(['saved' => (bool) $d['saved']]);
    }
    public function continuing(Request $r, CourseCommunity $s) { return response()->json(['courses' => $s->continuing($r->user())]); }
    public function questions(Request $r, Program $program) {
        $probe = new CourseQuestion(['program_id' => $program->id, 'student_id' => $r->user()->id]);
        $manager = $r->user()->can('answer', $probe);
        abort_unless($manager || $r->user()->can('create', [CourseQuestion::class, $program]), 403);
        $r->validate(['page' => ['nullable', 'integer', 'between:1,10000']]);
        return response()->json(CourseQuestion::where('program_id', $program->id)->when(! $manager, fn ($q) => $q->where('student_id', $r->user()->id))->latest('id')->paginate(20));
    }
    public function ask(Request $r, Program $program, CourseCommunity $s) {
        $this->authorize('create', [CourseQuestion::class, $program]);
        $d = $r->validate(['question' => ['required', 'string', 'max:3000']]); return response()->json($s->ask($r->user(), $program, $d['question']), 201);
    }
    public function answer(Request $r, CourseQuestion $question, CourseCommunity $s) {
        $this->authorize('answer', $question);
        $d = $r->validate(['answer' => ['required', 'string', 'max:5000'], 'publish' => ['required', 'boolean'], 'faq' => ['required_if:publish,true', 'nullable', 'array:ar,en,fr'],
            'faq.*' => ['array:question,answer'], 'faq.*.question' => ['required', 'string', 'max:500'], 'faq.*.answer' => ['required', 'string', 'max:5000']]);
        if ($d['publish']) foreach (['ar', 'en', 'fr'] as $l) \Illuminate\Support\Facades\Validator::make($d, ['faq.'.$l.'.question' => ['required'], 'faq.'.$l.'.answer' => ['required']])->validate();
        return response()->json($s->answer($r->user(), $question, $d));
    }
}
