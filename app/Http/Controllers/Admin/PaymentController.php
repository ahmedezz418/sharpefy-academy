<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(PaymentStatus::values())],
            'gateway' => ['nullable', Rule::in(array_keys(config('payments.gateways')))],
        ]);

        $payments = Payment::query()->with('invoice.payer:id,name,email', 'invoice.student:id,name')
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['gateway'] ?? null, fn ($q, $v) => $q->where('gateway', $v))
            ->latest('id')->paginate(20)->withQueryString()
            ->through(fn (Payment $p) => [
                'id' => $p->id,
                'invoice' => $p->invoice->number,
                'payer' => $p->invoice->payer->name,
                'student' => $p->invoice->student->name,
                'gateway' => $p->gateway,
                'status' => $p->status->value,
                'amount_cents' => $p->amount_cents,
                'refunded_cents' => $p->refunded_cents,
                'currency' => $p->currency,
                'failure_reason' => $p->failure_reason,
                'duplicate' => (bool) ($p->meta['duplicate_payment'] ?? false),
                'created_at' => $p->created_at->toIso8601String(),
                'is_manual' => $p->gateway === 'bank_transfer',
            ]);

        $summary = Payment::query()->whereIn('status', [PaymentStatus::Confirmed->value, PaymentStatus::PartiallyRefunded->value])
            ->selectRaw('count(*) as n, coalesce(sum(amount_cents - refunded_cents), 0) as net')->first();

        return Inertia::render('Admin/Payments', [
            'payments' => $payments,
            'filters' => ['status' => $filters['status'] ?? null, 'gateway' => $filters['gateway'] ?? null],
            'statuses' => PaymentStatus::values(),
            'gateways' => array_keys(config('payments.gateways')),
            'summary' => ['paid_count' => (int) $summary->n, 'net_cents' => (int) $summary->net, 'currency' => config('payments.currency')],
            'awaiting_transfer' => Payment::where('gateway', 'bank_transfer')->where('status', PaymentStatus::Processing->value)->count(),
        ]);
    }

    public function confirm(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $service->confirmBankTransfer($payment, $request->user());

        return back()->with('status', 'saved');
    }

    public function reject(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        $service->rejectBankTransfer($payment, $data['reason'] ?? 'rejected_by_admin');
        activity('payments')->causedBy($request->user())->performedOn($payment)->event('payment.rejected')->log('payment.rejected');

        return back()->with('status', 'saved');
    }

    public function refund(Request $request, Payment $payment, PaymentService $service): RedirectResponse
    {
        $data = $request->validate([
            // Entered in euros, stored in cents.
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['nullable', 'string', 'max:200'],
        ]);

        $service->refund($payment, (int) round($data['amount'] * 100), $data['reason'] ?? null, $request->user());

        return back()->with('status', 'saved');
    }
}
