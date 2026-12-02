<?php

namespace App\Http\Controllers\Learner;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Payments\PaymentManager;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** A guardian sees and pays for their children's invoices; a student for their own. A child never pays. */
class BillingController extends Controller
{
    public function index(Request $request, PaymentManager $gateways): Response
    {
        $invoices = Invoice::query()->where('user_id', $request->user()->id)
            ->with(['payments' => fn ($q) => $q->latest('id')])
            ->latest('id')->limit(100)->get();

        return Inertia::render('Learner/Billing', [
            'invoices' => $invoices->map(fn (Invoice $i) => $this->row($i)),
            'gateways' => $gateways->available(),
        ]);
    }

    /** A printable invoice. The browser's "save as PDF" produces the file, with correct Arabic shaping. */
    public function show(Request $request, Invoice $invoice)
    {
        $this->own($request, $invoice);

        return view('invoice', ['invoice' => $invoice->load('payer'), 'locale' => app()->getLocale()]);
    }

    public function coupon(Request $request, Invoice $invoice, InvoiceService $service, PaymentService $payments): RedirectResponse
    {
        $this->own($request, $invoice);
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        $invoice = $service->applyCoupon($invoice, $data['code'], $request->user());
        if ($invoice->amount_cents === 0) {
            $payments->settleFree($invoice); // a fully covered month needs no gateway
        }

        return back()->with('status', 'coupon_applied');
    }

    public function pay(Request $request, Invoice $invoice, PaymentService $payments): \Symfony\Component\HttpFoundation\Response
    {
        $this->own($request, $invoice);
        $data = $request->validate(['gateway' => ['required', 'string', Rule::in(array_keys(config('payments.gateways')))]]);

        $payment = $payments->start($invoice, $data['gateway'], [
            'success' => route('billing.return', ['invoice' => $invoice->id]),
            'cancel' => route('billing'),
            'webhook' => route('webhooks.handle', ['gateway' => $data['gateway']]),
        ]);

        // Hosted gateways take the customer away; a bank transfer stays here and shows its instructions.
        return $payment->checkout_url
            ? Inertia::location($payment->checkout_url)
            : back()->with('status', 'payment_started');
    }

    /**
     * Where a gateway sends the customer back. This page only reports what we already know:
     * it never confirms anything. Confirmation arrives separately, from the gateway to our webhook.
     */
    public function returned(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->own($request, $invoice);

        return redirect()->route('billing')->with('status', $invoice->fresh()->status === 'paid' ? 'payment_confirmed' : 'payment_pending');
    }

    private function own(Request $request, Invoice $invoice): void
    {
        abort_unless($invoice->user_id === $request->user()->id, 403);
    }

    private function row(Invoice $i): array
    {
        $payment = $i->payments->first();
        $open = $payment && $payment->status === PaymentStatus::Processing;

        return [
            'id' => $i->id,
            'number' => $i->number,
            'status' => $i->status,
            'student' => $i->snapshot['student'] ?? null,
            'program' => $i->snapshot['program'] ?? [],
            'cohort' => $i->snapshot['cohort'] ?? null,
            'period_start' => $i->period_start->format('Y-m-d'),
            'period_end' => $i->period_end->format('Y-m-d'),
            'sessions_count' => $i->sessions_count,
            'subtotal_cents' => $i->subtotal_cents,
            'discount_cents' => $i->discount_cents,
            'amount_cents' => $i->amount_cents,
            'currency' => $i->currency,
            'has_coupon' => $i->coupon_id !== null,
            'pending_payment' => $open ? [
                'gateway' => $payment->gateway,
                'instructions' => $payment->meta['instructions'] ?? null,
            ] : null,
        ];
    }
}
