<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\User;
use App\Services\LearningAccess;
use App\Services\SharpAwards;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InsightController extends Controller
{
    private function guard(Request $r, Program $program): void
    {
        abort_unless($program->programme_type === 'Insight' && app(LearningAccess::class)->active($r->user(), $program), 403);
    }

    public function start(Request $r, Program $program)
    {
        $this->guard($r, $program);
        $id = DB::transaction(function () use ($r, $program) {
            User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();
            $last = DB::table('insight_attempts')->where('program_id', $program->id)->where('user_id', $r->user()->id)->latest('id')->first();
            if ($last && ! $last->submitted_at) {
                return $last->id;
            }
            abort_if($last && ($last->score >= 12 || Carbon::parse($last->submitted_at)->addHours(24)->isFuture()), 409);
            abort_unless(DB::table('insight_questions')->where('program_id', $program->id)->count() >= 40, 422);
            $questions = DB::table('insight_questions')->where('program_id', $program->id)->inRandomOrder()->limit(20)->get()->all();

            return DB::table('insight_attempts')->insertGetId(['program_id' => $program->id, 'user_id' => $r->user()->id, 'questions' => json_encode($questions), 'created_at' => now(), 'updated_at' => now()]);
        });

        return redirect('/insight/'.$id);
    }

    public function show(Request $r, int $attempt)
    {
        $record = DB::table('insight_attempts')->where('id', $attempt)->where('user_id', $r->user()->id)->firstOrFail();
        $this->guard($r, Program::findOrFail($record->program_id));
        $questions = collect(json_decode($record->questions, true))->map(function ($q) {
            unset($q['correct']);
            $q['prompt'] = json_decode($q['prompt'], true);
            $q['options'] = json_decode($q['options'], true);

            return $q;
        });

        return response()->view('academy.insight', ['title' => 'Insight', 'description' => 'Insight', 'publicPath' => 'passport', 'noindex' => true, 'attempt' => $record, 'questions' => $questions])->header('Cache-Control', 'private, no-store');
    }

    public function submit(Request $r, int $attempt)
    {
        DB::transaction(function () use ($r, $attempt) {
            $record = DB::table('insight_attempts')->where('id', $attempt)->where('user_id', $r->user()->id)->lockForUpdate()->firstOrFail();
            $program = Program::findOrFail($record->program_id);
            $this->guard($r, $program);
            abort_if($record->submitted_at, 409);
            $d = $r->validate(['answers' => 'required|array|size:20', 'answers.*' => 'required|integer|between:0,3']);
            $questions = json_decode($record->questions, true);
            $score = 0;
            foreach ($questions as $q) {
                abort_unless(array_key_exists($q['id'], $d['answers']), 422);
                if ((int) $d['answers'][$q['id']] === (int) $q['correct']) {
                    $score++;
                }
            }
            DB::table('insight_attempts')->where('id', $attempt)->update(['answers' => json_encode($d['answers']), 'score' => $score, 'submitted_at' => now(), 'updated_at' => now()]);
            if ($score >= 12) {
                app(SharpAwards::class)->award($program, $r->user());
            }
        });

        return back();
    }

    public function bank(Program $program)
    {
        abort_unless($program->programme_type === 'Insight', 404);

        return view('academy.question-bank', ['title' => 'Insight', 'description' => 'Insight', 'publicPath' => 'admin/academy-launch', 'noindex' => true, 'program' => $program,
            'bank' => DB::table('insight_questions')->where('program_id', $program->id)->get()->map(fn ($q) => ['prompt' => json_decode($q->prompt, true), 'options' => json_decode($q->options, true), 'correct' => $q->correct])]);
    }

    public function saveBank(Request $r, Program $program)
    {
        abort_unless($program->programme_type === 'Insight', 404);
        $d = $r->validate(['questions' => 'required|json']);
        $questions = json_decode($d['questions'], true);
        Validator::make(['questions' => $questions], ['questions' => 'required|array|min:40|max:500', 'questions.*.prompt' => 'required|array:fr,en', 'questions.*.prompt.fr' => 'required|string|max:2000', 'questions.*.prompt.en' => 'required|string|max:2000', 'questions.*.options' => 'required|array:fr,en', 'questions.*.options.fr' => 'required|array|size:4', 'questions.*.options.en' => 'required|array|size:4', 'questions.*.options.*.*' => 'required|string|max:1000', 'questions.*.correct' => 'required|integer|between:0,3'])->validate();
        DB::transaction(function () use ($questions, $program) {
            Program::whereKey($program->id)->lockForUpdate()->firstOrFail();
            DB::table('insight_questions')->where('program_id', $program->id)->delete();
            foreach ($questions as $q) {
                DB::table('insight_questions')->insert(['program_id' => $program->id, 'prompt' => json_encode($q['prompt']), 'options' => json_encode($q['options']), 'correct' => $q['correct'], 'created_at' => now(), 'updated_at' => now()]);
            }$program->forceFill(['content_approved_at' => null])->save();
        });

        return back()->with('status',__('academy.save'));
    }
}
