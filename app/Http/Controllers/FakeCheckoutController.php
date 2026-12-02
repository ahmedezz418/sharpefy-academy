<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Payments\FakeGateway;
use App\Payments\PaymentManager;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The fake gateway's "hosted page". It sends a signed webhook back, like a real gateway would. */
class FakeCheckoutController extends Controller
{
    public function show(Payment $payment, PaymentManager $manager)
    {
        abort_unless($payment->gateway === 'fake' && $manager->get('fake')->isAvailable(), 404);

        return view('fake-checkout', ['payment' => $payment]);
    }

    public function complete(Request $request, Payment $payment, PaymentManager $manager, PaymentService $service): RedirectResponse
    {
        abort_unless($payment->gateway === 'fake' && $manager->get('fake')->isAvailable(), 404);
        $outcome = $request->validate(['outcome' => ['required', 'in:confirmed,failed,cancelled']])['outcome'];

        $fake = $manager->get('fake');
        foreach ($fake->parseWebhook(FakeGateway::webhookRequest($payment->id, $outcome, $payment->amount_cents)) as $event) {
            $service->handleEvent('fake', $event);
        }

        return redirect()->route('billing.return', ['invoice' => $payment->invoice_id]);
    }
}
