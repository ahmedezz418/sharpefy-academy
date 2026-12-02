<?php

namespace App\Console\Commands;

use App\Enums\EnrollmentStatus;
use App\Models\Subscription;
use App\Services\InvoiceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Monthly billing (masterplan §1.2): one invoice per active subscription for the coming calendar month.
 * Payment stays manual. Auto-renewal is a separate switch that is off until the client opts in.
 */
class BillSubscriptions extends Command
{
    protected $signature = 'afiidah:bill-subscriptions {--month= : YYYY-MM, default next month} {--dry-run}';

    protected $description = 'Create next month’s invoices for active subscriptions.';

    public function handle(InvoiceService $invoices): int
    {
        $month = $this->option('month')
            ? Carbon::createFromFormat('!Y-m', $this->option('month'))->startOfMonth()
            : now()->addMonthNoOverflow()->startOfMonth();

        $created = $skipped = 0;
        Subscription::query()->where('status', 'active')
            ->whereHas('enrollment', fn ($q) => $q->where('status', EnrollmentStatus::Active->value))
            ->with('enrollment.cohort.program', 'enrollment.cohort.plan', 'enrollment.student.guardian')
            ->each(function (Subscription $subscription) use ($invoices, $month, &$created, &$skipped) {
                if ($this->option('dry-run')) {
                    $skipped++;

                    return;
                }

                $invoice = $invoices->createFor($subscription->enrollment, $month->copy(), skipEmpty: true);
                $invoice?->wasRecentlyCreated ? $created++ : $skipped++;
            });

        $this->info(($this->option('dry-run') ? '[dry run] ' : '')."month {$month->format('Y-m')}: created {$created}, skipped {$skipped}");

        return self::SUCCESS;
    }
}
