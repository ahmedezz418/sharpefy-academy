<?php

namespace App\Services;

use App\Models\CareerPath;
use App\Models\Invoice;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProgrammeSales
{
    public function courses(User $user)
    {
        $q = Program::query()->whereIn('id', DB::table('programme_purchases')->where('user_id', $user->id)->whereIn('invoice_id', Invoice::where('status', 'paid')->whereHas('payments', fn ($p) => $p->whereIn('status', ['confirmed', 'partially_refunded']))->select('id'))->select('program_id'));
        if (! $user->isApproved() || ! $user->hasRole('student') || ! app(AcademyLaunch::class)->isOpen()) {
            return $q->whereRaw('1=0');
        }

        return $q->whereNotNull('content_approved_at')->whereNotNull('opening_at')->where('opening_at', '<=', now())->whereHas('lessons', fn ($l) => $l->where('status', 'published'));
    }

    public function invoice(User $user, string $code, bool $sharpview = false): Invoice
    {
        abort_unless($user->isApproved() && $user->hasRole('student') && ! $user->isChild(), 403);
        $program = Program::where('code', $code)->first();
        $path = CareerPath::where('code', $code)->first();
        abort_unless($program || $path, 404);
        $programs = $program ? collect([$program]) : $path->programs()->get();
        abort_unless($programs->isNotEmpty() && $programs->every(fn ($p) => app(AcademyLaunch::class)->programmeOpen($p)), 409);
        abort_if($path && count($path->program_codes) !== $programs->count(), 409);
        if ($sharpview) {
            abort_unless($program && $program->programme_type === 'Skill', 422);
        }
        $price = $sharpview ? 4900 : ($program ? $program->price_cents : $path->priceCents());
        abort_unless($price > 0, 422);
        $host=$program?->host_request_id?\App\Models\OrganizationRequest::find($program->host_request_id):null;
        if($host)abort_unless($host->status==='approved'&&($host->monthly_cents===0||($host->access_until&&$host->access_until->isFuture())),409);

        return DB::transaction(function () use ($user, $code, $price, $programs, $program, $path, $sharpview,$host) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $key = $code.($sharpview ? '-sharpview' : '');
            if ($existing = Invoice::where('user_id', $user->id)->where('snapshot->purchase_code', $key)->where('status', 'open')->first()) {
                return $existing;
            }
            abort_if(Invoice::where('user_id', $user->id)->where('snapshot->purchase_code', $key)->where('status', 'paid')->exists(), 409);

            return Invoice::create(['number' => app(InvoiceService::class)->nextNumber((int) now()->format('Y')), 'user_id' => $user->id, 'student_id' => $user->id, 'enrollment_id' => null, 'period_start' => now()->toDateString(), 'period_end' => now()->toDateString(), 'subtotal_cents' => $price, 'amount_cents' => $price, 'currency' => 'EUR',
                'snapshot' => ['host_request_id'=>$host?->id,'platform_commission_cents'=>$host?(int)round($price*$host->commission_percent/100):null,'purchase_code' => $key, 'program' => ($program ?? $path)->getTranslations($program ? 'title' : 'name'), 'student' => $user->name, 'program_codes' => $sharpview ? [] : $programs->pluck('code')->all(), 'sharpview_program_id' => $sharpview ? $program->id : null]]);
        });
    }

    public function activate(Invoice $invoice): void
    {
        foreach (Program::whereIn('code', $invoice->snapshot['program_codes'] ?? [])->get() as $program) {
            DB::table('programme_purchases')->insertOrIgnore(['invoice_id' => $invoice->id, 'user_id' => $invoice->student_id, 'program_id' => $program->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
