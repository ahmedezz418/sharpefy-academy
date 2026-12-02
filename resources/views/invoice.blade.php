<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @php
        $snap = $invoice->snapshot;
        $program = $snap['program'][$locale] ?? $snap['program']['ar'] ?? '';
        $money = fn (int $c) => number_format($c / 100, 2, '.', ',').' '.$invoice->currency;
        $t = fn ($ar, $en, $fr) => ['ar' => $ar, 'en' => $en, 'fr' => $fr][$locale];
    @endphp
    <title>{{ $invoice->number }}</title>
    @include('partials.theme-head')
    <style>
        body { font-family: system-ui, "Segoe UI", Tahoma, sans-serif; color: #040f15; margin: 0; padding: 24px; background: #fff; }
        main { max-width: 760px; margin: 0 auto; }
        h1 { font-size: 24px; margin: 0 0 4px; line-height: 1.5; }
        .muted { color: #5a6b73; }
        table { width: 100%; border-collapse: collapse; margin: 24px 0; }
        th, td { text-align: start; padding: 10px 8px; border-bottom: 1px solid #dde3e6; line-height: 1.7; }
        td.num, th.num { text-align: end; white-space: nowrap; }
        .total td { font-weight: 700; border-bottom: 0; }
        .status { display: inline-block; padding: 2px 10px; border: 1px solid #143545; border-radius: 999px; font-size: 14px; }
        .actions { margin-top: 24px; }
        button { font: inherit; min-height: 44px; padding: 0 18px; border-radius: 12px; border: 1px solid #143545; background: #143545; color: #fff; cursor: pointer; }
        @media print { .actions { display: none; } body { padding: 0; } }
        @media screen { body { background: var(--af-bg); color: var(--af-text); } .muted { color: inherit; opacity: .8; } }
    </style>
</head>
<body>
<main>
    <h1>{{ $t('فاتورة', 'Invoice', 'Facture') }} {{ $invoice->number }}</h1>
    <p class="muted">
        {{ $t('أكاديمية شاربفاي', 'Sharpefy Academy', 'Sharpefy Academy') }} · {{ $invoice->created_at->translatedFormat('j F Y') }}
        · <span class="status">{{ $t(['open' => 'مفتوحة', 'paid' => 'مدفوعة', 'void' => 'ملغاة'][$invoice->status], ucfirst($invoice->status), ['open' => 'Ouverte', 'paid' => 'Payée', 'void' => 'Annulée'][$invoice->status]) }}</span>
    </p>
    <p>
        <strong>{{ $t('العميل', 'Billed to', 'Facturé à') }}:</strong> {{ $invoice->payer->name }}<br>
        <strong>{{ $t('الطالب', 'Student', 'Élève') }}:</strong> {{ $snap['student'] ?? '' }}
    </p>
    <table>
        <thead>
        <tr>
            <th>{{ $t('البند', 'Item', 'Article') }}</th>
            <th>{{ $t('الفترة', 'Period', 'Période') }}</th>
            <th class="num">{{ $t('الحصص', 'Sessions', 'Séances') }}</th>
            <th class="num">{{ $t('المبلغ', 'Amount', 'Montant') }}</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>{{ $program }}<br><span class="muted">{{ $snap['cohort'] ?? '' }}</span></td>
            <td>{{ $invoice->period_start->format('Y-m-d') }} → {{ $invoice->period_end->format('Y-m-d') }}</td>
            <td class="num">{{ $invoice->sessions_count }}</td>
            <td class="num">{{ $money($invoice->subtotal_cents) }}</td>
        </tr>
        @if ($invoice->discount_cents > 0)
            <tr>
                <td colspan="3">{{ $t('خصم', 'Discount', 'Remise') }}</td>
                <td class="num">− {{ $money($invoice->discount_cents) }}</td>
            </tr>
        @endif
        <tr class="total">
            <td colspan="3">{{ $t('الإجمالي', 'Total', 'Total') }}</td>
            <td class="num">{{ $money($invoice->amount_cents) }}</td>
        </tr>
        </tbody>
    </table>
    <div class="actions"><button onclick="window.print()">{{ $t('طباعة أو حفظ PDF', 'Print or save as PDF', 'Imprimer ou enregistrer en PDF') }}</button></div>
</main>
</body>
</html>
