<?php

namespace App\Http\Controllers;

use App\Models\FormDefinition;
use App\Models\FormSubmission;
use App\Models\Program;
use App\Services\FormService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class FormController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', FormDefinition::class);

        return Inertia::render('Admin/Forms', ['forms' => FormDefinition::latest()->paginate(15)]);
    }

    public function edit(FormDefinition $form)
    {
        $this->authorize('update', $form);

        return Inertia::render('Admin/FormBuilder', ['form' => $form]);
    }

    public function create()
    {
        $this->authorize('create', FormDefinition::class);

        return Inertia::render('Admin/FormBuilder', ['form' => null]);
    }

    public function save(Request $r, FormService $service, ?FormDefinition $form = null)
    {
        $form ? $this->authorize('update', $form) : $this->authorize('create', FormDefinition::class);
        $f = $service->save($form, $r->all());

        return redirect('/admin/forms/'.$f->id.'/edit')->with('status', 'saved');
    }

    public function show(Request $r, FormDefinition $form)
    {
        abort_unless($form->status === 'published', 404);
        if (in_array($form->kind, ['placement', 'support'])) {
            if (! $r->user()) {
                return redirect('/login');
            }abort_if($r->user()->isChild(), 403);
        }

        return response()->view('forms.show', ['form' => $form, 'preview' => false])->header('Cache-Control', 'private, no-store');
    }

    public function preview(FormDefinition $form)
    {
        $this->authorize('update', $form);

        return view('forms.show', ['form' => $form, 'preview' => true]);
    }

    public function submit(Request $r, FormDefinition $form, FormService $s)
    {
        abort_unless($form->status === 'published', 404);
        if (in_array($form->kind, ['placement', 'support'])) {
            if (! $r->user()) {
                return redirect('/login');
            }abort_if($r->user()->isChild(), 403);
        }
        $submission = $s->submit($form, $r);

        return $r->user() ? redirect('/requests/'.$submission->id) : back()->with('form_received', true);
    }

    private function filters(Request $r, FormDefinition $form)
    {
        $d = $r->validate(['q' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['new', 'reviewing', 'closed', 'approved', 'rejected'])]]);

        return $form->submissions()->with('user:id,name')->when($d['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($d['q'] ?? null, fn ($q, $v) => $q->where(fn ($q) => $q->where('answers', 'like', '%'.$v.'%')->orWhereHas('user', fn ($q) => $q->where('name', 'like', '%'.$v.'%'))));
    }

    public function inbox(Request $r, FormDefinition $form)
    {
        $this->authorize('viewAny', FormSubmission::class);

        return Inertia::render('Admin/FormInbox', ['form' => ['id' => $form->id, 'titles' => $form->titles, 'kind' => $form->kind],
            'submissions' => $this->filters($r, $form)->latest()->paginate(15)->withQueryString()->through(fn ($s) => [
                'id' => $s->id, 'answers' => $this->answers($s), 'fields' => $s->schema_snapshot, 'user' => $s->user?->only('id', 'name'),
                'status' => $s->status, 'staff_notes' => $s->staff_notes, 'recommended_program_id' => $s->recommended_program_id,
                'assessment_at' => $s->assessment_at?->setTimezone($s->assessment_timezone ?? 'UTC')->format('Y-m-d\TH:i'), 'assessment_timezone' => $s->assessment_timezone, 'coupon_id' => $s->coupon_id,
            ]), 'filters' => $r->only('q', 'status'),
            'programs' => Program::whereIn('state', ['registration_open', 'full', 'started'])->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->title]),
        ]);
    }

    private function answers(FormSubmission $s): array
    {
        return collect($s->answers)->map(fn ($v, $key) => is_array($v) ? ['name' => $v['name'], 'url' => route('forms.file', ['submission' => $s->id, 'field' => $key])] : $v)->all();
    }

    public function review(Request $r, FormSubmission $submission, FormService $s)
    {
        $this->authorize('update', $submission);
        $d = $r->validate(['status' => ['required', Rule::in(['new', 'reviewing', 'closed', 'rejected'])], 'staff_notes' => ['nullable', 'string', 'max:5000'],
            'recommended_program_id' => ['nullable', Rule::exists('programs', 'id')->whereIn('state', ['registration_open', 'full', 'started'])],
            'assessment_at' => ['nullable', 'date', 'after:now'], 'assessment_timezone' => ['nullable', 'required_with:assessment_at', 'timezone'],
        ]);
        if (! empty($d['assessment_at'])) {
            $d['assessment_at'] = Carbon::parse($d['assessment_at'], $d['assessment_timezone'])->utc();
        }
        $s->review($submission, $d, $r->user());

        return back()->with('status', 'saved');
    }

    public function export(Request $r, FormDefinition $form)
    {
        $this->authorize('viewAny', FormSubmission::class);
        $query = $this->filters($r, $form)->orderBy('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['id', 'status', 'submitted_at', 'field', 'answer'], ',', '"', '');
            $safe = fn ($v) => preg_match('/^[\s]*[=+@-]/u', $v) ? "'".$v : $v;
            foreach ($query->cursor() as $s) {
                foreach ($s->answers as $key => $answer) {
                    fputcsv($out, [$s->id, $s->status, $s->created_at->toIso8601String(), $safe($key), $safe(is_array($answer) ? $answer['name'] : (string) $answer)], ',', '"', '');
                }
            }
            fclose($out);
        }, 'submissions-'.$form->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store', 'Content-Security-Policy' => "sandbox; default-src 'none'"]);
    }

    public function requests(Request $r)
    {
        return Inertia::render('Requests', ['submissions' => FormSubmission::where('user_id', $r->user()->id)->with('form:id,titles')->latest()->paginate(15)->through(fn ($s) => ['id' => $s->id, 'titles' => $s->form->titles, 'status' => $s->status])]);
    }

    public function result(Request $r, FormSubmission $submission)
    {
        $this->authorize('view', $submission);

        return response()->view('forms.result', ['submission' => $submission, 'answers' => $this->answers($submission)])->header('Cache-Control', 'private, no-store');
    }

    public function file(Request $r, FormSubmission $submission, string $field)
    {
        $this->authorize('view', $submission);
        $v = $submission->answers[$field] ?? null;
        abort_unless(is_array($v) && isset($v['path']), 404);

        return response()->file(Storage::disk('forms')->path($v['path']), ['Content-Type' => $v['mime'], 'Content-Disposition' => 'attachment; filename="attachment"', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
