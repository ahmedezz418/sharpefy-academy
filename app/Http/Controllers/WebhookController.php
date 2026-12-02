<?php

namespace App\Http\Controllers;

use App\Payments\InvalidWebhook;
use App\Payments\PaymentManager;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * One endpoint per gateway: POST /webhooks/{gateway}. No login and no CSRF token (the sender is a server),
 * so the gateway driver alone decides whether the message is genuine.
 */
class WebhookController extends Controller
{
    public function handle(Request $request, string $gateway, PaymentManager $manager, PaymentService $payments): Response
    {
        if (! array_key_exists($gateway, config('payments.gateways'))) {
            return response('', 404);
        }

        $driver = $manager->get($gateway);
        if (! $driver->isAvailable()) {
            return response('', 404);
        }

        try {
            $events = $driver->parseWebhook($request);
        } catch (InvalidWebhook $e) {
            Log::warning('Rejected webhook', ['gateway' => $gateway, 'reason' => $e->getMessage(), 'ip' => $request->ip()]);

            return response('', 400);
        }

        foreach ($events as $event) {
            $payments->handleEvent($gateway, $event);
        }

        // 200 tells the gateway to stop retrying. Anything that threw above becomes a 500 and is retried.
        return response('', 200);
    }
}
