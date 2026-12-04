<?php

namespace App\Http\Controllers;

use App\Models\CareerPath;
use App\Models\Certificate;
use App\Models\Department;
use App\Models\FounderSeat;
use App\Models\Invoice;
use App\Models\MiniBrief;
use App\Models\OrganizationRequest;
use App\Models\Program;
use App\Models\SharpEvidence;
use App\Models\Submission;
use App\Services\AcademyLaunch;
use App\Services\BundleMemberships;
use App\Services\LearningAccess;
use App\Services\OrganizationOffers;
use App\Services\ProgrammeSales;
use App\Services\SettingLock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AcademyController extends Controller
{
    public function purchase(Request $r, string $code)
    {
        $d = $r->validate(['sharpview' => 'sometimes|boolean']);
        app(ProgrammeSales::class)->invoice($r->user(), $code, (bool) ($d['sharpview'] ?? false));

        return redirect('/billing');
    }

    public function contact(Request $r, string $locale)
    {
        $d = $r->validate(['first_name' => 'required|string|max:100', 'email' => 'required|email:rfc|max:255', 'topic' => 'required|in:learning,organizations,juniors,other', 'message' => 'required|string|max:10000', 'consent' => 'accepted', 'website' => 'nullable|max:0']);
        DB::table('academy_contacts')->insert(['first_name' => $d['first_name'], 'email' => Crypt::encryptString($d['email']), 'topic' => $d['topic'], 'message' => $d['message'], 'locale' => $locale, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('status', __('academy.request_sent'));
    }

    public function page(Request $r, string $locale, string $page = 'home')
    {
        $launch = app(AcademyLaunch::class);
        $programs = Program::whereNotNull('programme_type')->whereNull('host_request_id')->orderBy('code')->get();
        $open = $programs->filter(fn ($p) => $launch->programmeOpen($p));
        $data = ['page' => $page, 'title' => __('academy.'.match ($page) {
            'home' => 'home_title','mini-briefs' => 'brief_title','truth' => 'truth_title','team' => 'team_title','pricing' => 'price_title','about' => 'about_title','faq' => 'faq_title','method' => 'method_title',default => $page
        }),
            'description' => __('academy.home_intro'), 'publicPath' => $page === 'home' ? '' : $page,
            'launch' => $launch, 'programs' => $programs, 'paths' => CareerPath::orderBy('code')->get(), 'hubs' => Department::whereIn('slug', ['dai', 'mkt', 'dsn', 'web', 'sas', 'mob', 'cld', 'cyb', 'trf', 'ops', 'car'])->orderBy('sort')->get(),
            'founder' => $r->user() ? FounderSeat::where('user_id', $r->user()->id)->first() : null,
            'remaining' => max(0, 100 - FounderSeat::count()), 'days' => max(0, (int) ceil(now()->diffInSeconds($launch->opening(), false) / 86400)),
            'counters' => ['founders' => FounderSeat::count(), 'briefs' => MiniBrief::count(), 'sprints' => MiniBrief::whereNotNull('submitted_at')->count() + SharpEvidence::where('kind','sprint')->count() + Submission::whereHas('assignment.cohort.program',fn($p)=>$p->whereNotNull('programme_type'))->count(),
                'sharpstones' => SharpEvidence::where('kind', 'sharpstone')->where('status', 'approved')->count(), 'programmes' => $open->count(), 'hubs' => $open->pluck('department_id')->unique()->count()],
            'journal' => DB::table('academy_journal')->where('publish_at', '<=', now())->orderByDesc('publish_at')->get()];

        if ($page === 'home') {
            $data['bodyText'] = fn ($key) => (! app()->environment('production') || config('public-site.copy_approved')) ? __('public.'.$key) : __('public.copy_pending');
            $data['homeSections'] = app(\App\Services\SiteEditor::class)->publicHome();
        }

        return response()->view($page === 'home' ? 'public.page' : 'academy.page', $data)->header('Cache-Control', 'private, no-store');
    }

    public function claim(Request $r, AcademyLaunch $launch)
    {
        $r->validate(['consent' => 'accepted']);
        $launch->founder($r->user());

        return back()->with('status', __('academy.request_sent'));
    }

    public function cancelFounder(Request $r)
    {
        FounderSeat::where('user_id', $r->user()->id)->whereNull('cancelled_at')->update(['cancelled_at' => now()]);

        return back()->with('status', __('academy.cancelled'));
    }

    public function passport(Request $r)
    {
        $certificates = Certificate::where('student_id', $r->user()->id)->whereNull('revoked_at')->with('program')->get();
        $evidence = SharpEvidence::where('user_id', $r->user()->id)->with('program')->latest()->get();

        return response()->view('academy.passport', ['title' => __('academy.passport'), 'description' => __('academy.retained'), 'certificates' => $certificates, 'evidence' => $evidence, 'programs' => app(BundleMemberships::class)->courses($r->user())->get()->merge(app(ProgrammeSales::class)->courses($r->user())->get())->unique('id'), 'paths' => CareerPath::get(), 'invitations' => DB::table('academy_space_members')->join('organization_requests', 'organization_requests.id', '=', 'academy_space_members.organization_request_id')->where('academy_space_members.user_id', $r->user()->id)->whereNull('accepted_at')->get(['academy_space_members.id', 'organization']),
            'founder' => FounderSeat::where('user_id', $r->user()->id)->first(), 'publicPath' => 'passport', 'noindex' => true])->header('Cache-Control', 'private, no-store');
    }

    public function evidence(Request $r)
    {
        $d = $r->validate(['program_id' => 'required|integer|exists:programs,id', 'kind' => 'required|in:sharpstone,sharpview,sprint', 'body' => 'required|string|max:15000', 'sprint_number' => 'required_if:kind,sprint|nullable|integer|min:1|max:52', 'career_path_id' => 'nullable|integer|exists:career_paths,id']);
        $p = Program::findOrFail($d['program_id']);
        if (! empty($d['career_path_id'])) {
            $path = CareerPath::findOrFail($d['career_path_id']);
            abort_unless(in_array($p->code, $path->program_codes ?? [], true) && $d['kind'] !== 'sprint', 422);
        }
        abort_unless(app(LearningAccess::class)->active($r->user(), $p), 403);
        if ($d['kind'] === 'sharpview') {
            abort_unless($p->delivery_format === 'live' || CareerPath::get()->contains(fn ($path) => in_array($p->code, $path->program_codes ?? [], true)), 422);
        }
        if ($d['kind'] === 'sprint') {
            abort_if((int) $d['sprint_number'] > $p->weeks, 422);
        }
        if ($d['kind'] === 'sharpview') {
            $pro = app(BundleMemberships::class)->current($r->user())?->plan_key === 'pass_pro';
            $paid = Invoice::where('user_id', $r->user()->id)->where('status', 'paid')->where('snapshot->sharpview_program_id', $p->id)->whereHas('payments', fn ($q) => $q->whereIn('status', ['confirmed', 'partially_refunded']))->exists();
            abort_unless($pro || $paid || $p->delivery_format === 'live', 403);
        }
        $work = SharpEvidence::firstOrNew(['user_id' => $r->user()->id, 'program_id' => $p->id, 'kind' => $d['kind'], 'career_path_id' => $d['career_path_id'] ?? null, 'sprint_number' => $d['kind'] === 'sprint' ? (int) $d['sprint_number'] : null]);
        abort_if($work->exists && $work->status === 'approved', 409);
        $work->body = $d['body'];
        $work->forceFill(['status' => 'submitted', 'reviewed_by' => null, 'reviewed_at' => null, 'sharp_edge' => false])->save();

        return back()->with('status', __('academy.received'));
    }

    public function organization(Request $r)
    {
        $d = $r->validate(['kind' => 'required|in:host,access,space', 'plan' => 'required|in:start,pro,plus,studio,standard', 'organization' => 'required|string|max:255', 'learners' => 'required|integer|min:1|max:100000', 'impact' => 'sometimes|boolean', 'proof' => 'required_if:impact,1|nullable|file|mimes:pdf,png,jpg,jpeg|max:4096']);
        abort_if($r->user()->isChild(), 403);
        $path = $r->file('proof')?->store('impact', 'learning');
        try {
            DB::transaction(function () use ($r, $d, $path) {
                SettingLock::lock();
                $quote = app(OrganizationOffers::class)->quote($d['kind'], $d['plan'], (int) $d['learners']);
                abort_if(OrganizationRequest::where('user_id', $r->user()->id)->where('kind', $d['kind'])->whereIn('status', ['pending', 'approved'])->exists(), 409);
                $offerCount = OrganizationRequest::where('kind', $d['kind'])->whereIn('status', ['pending', 'approved'])->count();
                OrganizationRequest::create(['user_id' => $r->user()->id, 'kind' => $d['kind'], 'plan' => $d['plan'], 'organization' => $d['organization'], 'learners' => $d['learners'],
                    'impact' => (bool) ($d['impact'] ?? false), 'proof_path' => $path, 'monthly_cents' => $quote['cents'], 'commission_percent' => $quote['commission'],
                    'free_months' => match ($d['kind']) {
                        'host' => $offerCount < 30 ? 3 : 0,'space' => $offerCount < 3 ? 2 : 0,'access' => $d['learners'] <= 5 ? 1 : 0
                    }]);
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('learning')->delete($path);
            }throw $e;
        }

        return back()->with('status',__('academy.request_sent'));
    }
}
