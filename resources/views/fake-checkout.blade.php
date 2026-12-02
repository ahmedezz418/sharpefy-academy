<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Test checkout</title>
    @include('partials.theme-head')
    <style>
        body { font-family: system-ui, sans-serif; background: var(--af-bg); color: var(--af-text); display: grid; place-items: center; min-height: 100dvh; margin: 0; padding: 16px; }
        main { background: var(--af-bg); border: 1px solid currentColor; border-radius: 16px; padding: 24px; max-width: 420px; width: 100%; }
        h1 { font-size: 20px; margin: 0 0 8px; }
        p { margin: 0 0 16px; line-height: 1.6; }
        .warn { border: 1px solid currentColor; border-radius: 8px; padding: 10px 12px; font-size: 14px; }
        button { font: inherit; min-height: 44px; border-radius: 12px; border: 0; padding: 0 18px; cursor: pointer; width: 100%; margin-top: 8px; }
        .ok { background: #143545; color: #fff; }
        .no { background: #e8edf0; }
    </style>
</head>
<body>
<main>
    <h1>Test checkout (fake gateway)</h1>
    <p class="warn">Development only. No real money moves.</p>
    <p>Invoice {{ $payment->invoice->number }}: <strong>{{ number_format($payment->amount_cents / 100, 2) }} {{ $payment->currency }}</strong></p>
    <form method="post" action="{{ URL::signedRoute('payments.fake.complete', ['payment' => $payment->id]) }}">
        @csrf
        <button class="ok" name="outcome" value="confirmed">Pay</button>
        <button class="no" name="outcome" value="failed">Make it fail</button>
        <button class="no" name="outcome" value="cancelled">Cancel</button>
    </form>
</main>
</body>
</html>
