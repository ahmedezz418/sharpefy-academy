<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Program;
use App\Services\CertificateService;
use App\Services\CertificatePdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CertificateController extends Controller
{
    public function index(Request $r)
    {
        $this->authorize('viewAny', Certificate::class);
        $u = $r->user();

        return Inertia::render('Certificates', ['certificates' => Certificate::query()->whereHas('student')->when(! $u->staffCan('certificates.manage'), fn ($q) => $q->where(fn ($q) => $q->where('student_id', $u->id)->orWhereHas('student', fn ($q) => $q->where('guardian_id', $u->id))))->with('student:id,name', 'program:id,title')->latest()->paginate(15)->through(fn ($c) => ['id' => $c->id, 'code' => $c->code, 'kind' => $c->kind, 'student' => $c->student_display_name ?: $c->student->name, 'program' => $c->program_display_name ?: $c->program->title, 'issued_at' => $c->issued_at->toDateString(), 'revoked' => (bool) $c->revoked_at]),
            'selection' => $u->hasAnyRole(['admin','super_admin']) ? ['student' => \App\Models\User::role('student')->whereKey($r->integer('student_id'))->first(['id','name','email']), 'program_id' => Program::whereKey($r->integer('program_id'))->value('id')] : null,
            'canIssue' => $u->hasAnyRole(['admin', 'super_admin']), 'programs' => $u->hasAnyRole(['admin', 'super_admin']) ? Program::orderBy('id')->get()->map(fn ($p) => ['id' => $p->id, 'title' => $p->title]) : [],
        ]);
    }

    public function issue(Request $r, CertificateService $s)
    {
        $this->authorize('create', Certificate::class);
        $d = $r->validate(['student_id' => ['required', 'integer', 'exists:users,id'], 'program_id' => ['required', 'integer', 'exists:programs,id'], 'kind' => ['sometimes', 'required', Rule::in(['attendance', 'completion', 'level_report', 'ijazah'])], 'details' => ['nullable', 'string', 'max:5000'], 'attested' => ['accepted'],
            'student_display_name' => ['nullable', 'string', 'max:200'], 'program_display_name' => ['nullable', 'string', 'max:255']]);
        $s->issue($d, $r->user());

        return back()->with('status', 'saved');
    }

    public function show(Certificate $certificate)
    {
        $this->authorize('view', $certificate);

        return response()->view('certificates.print', ['certificate' => $certificate])->header('Cache-Control', 'private, no-store');
    }

    public function verify(string $code)
    {
        abort_unless(preg_match('/^[A-Z0-9]{32}$/', $code), 404);
        $c = Certificate::where('code', $code)->firstOrFail();

        return response()->view('certificates.verify', ['record' => $c->only('code', 'kind', 'issued_at', 'revoked_at')])->header('Cache-Control', 'no-store');
    }

    public function download(Certificate $certificate, CertificatePdf $pdf)
    {
        $this->authorize('view', $certificate);
        abort_if($certificate->revoked_at, 410);
        $path = $certificate->pdf_path;
        if (! $path || ! Storage::disk('certificates')->exists($path)) $path = $pdf->store($certificate);
        return response()->download(Storage::disk('certificates')->path($path), 'sharpefy-certificate-'.$certificate->code.'.pdf',
            ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function revoke(Request $r, Certificate $certificate, CertificateService $s)
    {
        $this->authorize('update', $certificate);
        $s->revoke($certificate, $r->user());

        return back();
    }
}
