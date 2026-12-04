<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LessonRequest;
use App\Models\CareerPath;
use App\Models\CourseUnit;
use App\Models\OrganizationRequest;
use App\Models\Program;
use App\Models\Setting;
use App\Models\SharpEvidence;
use App\Services\AcademyLaunch;
use App\Services\ContentService;
use App\Services\SettingLock;
use App\Services\SharpAwards;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AcademyLaunchController extends Controller
{
    public function index()
    {
        return view('academy.admin', ['title' => __('academy.admin'), 'description' => __('academy.admin'), 'publicPath' => 'admin/academy-launch', 'noindex' => true,
            'launch' => app(AcademyLaunch::class), 'programs' => Program::whereNotNull('programme_type')->withCount(['lessons' => fn ($q) => $q->where('status', 'published')])->get(),
            'evidence' => SharpEvidence::with('program', 'user')->latest()->limit(50)->get(), 'requests' => OrganizationRequest::with('user')->latest()->limit(50)->get()]);
    }

    public function settings(Request $r)
    {
        $d = $r->validate(['opening_date' => 'required|date', 'force_open' => 'sometimes|boolean']);
        DB::transaction(function () use ($d, $r) {
            SettingLock::lock();
            Setting::updateOrCreate(['key' => 'academy_launch'], ['value' => ['opening_date' => Carbon::parse($d['opening_date'], 'Europe/London')->toIso8601String(), 'force_open' => (bool) ($d['force_open'] ?? false)]]);
            activity('academy')->causedBy($r->user())->event('launch.updated')->log('launch.updated');
        });

        return back()->with('status', __('academy.save'));
    }

    public function content(LessonRequest $r, Program $program)
    {
        abort_unless($program->programme_type, 404);
        $r->validate(['titles.fr' => 'required|string|max:255', 'titles.en' => 'required|string|max:255', 'sprint' => 'required|integer|min:1|max:52']);
        $unit = CourseUnit::firstOrCreate(['program_id' => $program->id, 'position' => $r->integer('sprint')], ['titles' => ['fr' => 'Sprint '.$r->integer('sprint'), 'en' => 'Sprint '.$r->integer('sprint')]]);
        $lesson = app(ContentService::class)->save($program, $r->validated(), upload: $r->file('upload'));
        $lesson->course_unit_id = $unit->id;
        $lesson->save();

        return back()->with('status', __('academy.save'));
    }

    public function upload(LessonRequest $r)
    {
        $r->validate(['program_id' => 'required|integer|exists:programs,id']);

        return $this->content($r, Program::findOrFail($r->integer('program_id')));
    }

    public function approve(Request $r, Program $program)
    {
        $d = $r->validate(['opening_at' => 'nullable|date', 'approved' => 'accepted']);
        abort_unless($program->programme_type && $program->lessons()->where('status', 'published')->exists(), 422);
        foreach (['fr', 'en'] as $locale) {
            abort_unless($program->getTranslation('title', $locale, false), 422);
        }
        if ($program->programme_type === 'Insight') {
            abort_unless(DB::table('insight_questions')->where('program_id', $program->id)->count() >= 40, 422);
        }
        $program->forceFill(['content_approved_at' => now(), 'opening_at' => $d['opening_at'] ?? app(AcademyLaunch::class)->opening()])->save();
        activity('academy')->causedBy($r->user())->performedOn($program)->event('programme.approved')->log('programme.approved');

        return back()->with('status', __('academy.save'));
    }

    public function review(Request $r, SharpEvidence $evidence)
    {
        $d = $r->validate(['decision' => 'required|in:approved,needs_revision', 'feedback' => 'required|string|max:10000', 'sharp_edge' => 'sometimes|boolean']);
        abort_if($evidence->user_id === $r->user()->id, 403);
        $evidence->forceFill(['status' => $d['decision'], 'feedback' => $d['feedback'], 'reviewed_by' => $r->user()->id, 'reviewed_at' => now(), 'sharp_edge' => $evidence->kind === 'sharpstone' && $d['decision'] === 'approved' && (bool) ($d['sharp_edge'] ?? false)])->save();
        $program = $evidence->program;
        if ($evidence->career_path_id) {
            app(SharpAwards::class)->career(CareerPath::findOrFail($evidence->career_path_id), $evidence->user, $r->user());
        }
        if ($program->programme_type === 'Skill' && ! $evidence->career_path_id) {
            $sprints = SharpEvidence::where('program_id', $program->id)->where('user_id', $evidence->user_id)->where('kind', 'sprint')->whereNull('career_path_id')->where('status', 'approved')->distinct()->count('sprint_number');
            $stone = SharpEvidence::where('program_id', $program->id)->where('user_id', $evidence->user_id)->where('kind', 'sharpstone')->whereNull('career_path_id')->where('status', 'approved')->exists();
            if ($stone && $sprints >= $program->weeks) {
                app(SharpAwards::class)->award($program, $evidence->user, $r->user());
            }
        }
        activity('academy')->causedBy($r->user())->performedOn($evidence)->event('evidence.reviewed')->log('evidence.reviewed');

        return back()->with('status', __('academy.save'));
    }

    public function journal(Request $r)
    {
        $d = $r->validate(['fr' => 'required|string|max:500', 'en' => 'required|string|max:500', 'publish_at' => 'required|date']);
        DB::table('academy_journal')->insert(['title' => json_encode(['fr' => $d['fr'], 'en' => $d['en']]), 'publish_at' => Carbon::parse($d['publish_at'], 'Europe/London'), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', __('academy.save'));
    }

    public function organization(Request $r, OrganizationRequest $organization)
    {
        $d = $r->validate(['decision' => 'required|in:approved,rejected']);
        if ($d['decision'] === 'approved') {
            abort_unless(! $organization->impact || $organization->proof_path, 422);
        }
        abort_if($organization->approved_at && $d['decision'] === 'approved', 409);
        $organization->forceFill(['status' => $d['decision'], 'approved_at' => $d['decision'] === 'approved' ? now() : null, 'access_until' => $d['decision'] === 'approved' && $organization->free_months ? now()->addMonthsNoOverflow($organization->free_months) : null])->save();

        return back()->with('status', __('academy.save'));
    }

    public function proof(OrganizationRequest $organization)
    {
        abort_unless($organization->proof_path, 404);

        return response()->download(Storage::disk('learning')->path($organization->proof_path), 'impact-proof', ['Cache-Control' => 'private,no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function path(Request $r, CareerPath $path)
    {
        $d = $r->validate(['program_codes' => 'required|array|min:1|max:50', 'program_codes.*' => 'required|string|distinct|exists:programs,code', 'start_level' => 'required|in:F,P,E,X']);
        $path->update($d);

        return back()->with('status',__('academy.save'));
    }
}
