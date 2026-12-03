<?php

namespace App\Console\Commands\Maintenance;

use App\Models\Tenant;
use App\Services\InvoiceReminder;
use Illuminate\Console\Command;

/**
 * Daily: a week before a business's paid-until date, raise next month's
 * invoice and remind the owner; keep reminding every 3 days while it is
 * unpaid. The platform's own business is never billed.
 */
class GenerateSubscriptionInvoices extends Command
{
    protected $signature = 'billing:invoices {--days-before=7}';

    protected $description = 'Raise upcoming subscription invoices and remind owners of unpaid ones';

    public function handle(InvoiceReminder $reminder): int
    {
        $issued = 0;
        $reminded = 0;

        $tenants = Tenant::where('is_platform', false)
            ->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('paid_until')->orWhere('paid_until', '<=', now()->addDays((int) $this->option('days-before'))))
            ->get();

        foreach ($tenants as $tenant) {
            $hadOpen = $tenant->invoices()->where('status', 'open')->exists();
            $invoice = $tenant->openInvoice();
            $issued += $hadOpen ? 0 : 1;

            if (! $invoice->reminded_at || $invoice->reminded_at->lt(now()->subDays(3))) {
                try {
                    $reminder->send($invoice);
                    $reminded++;
                } catch (\Throwable $e) {
                    report($e); // one owner's bad email/phone must not stop the others
                }
            }
        }

        $this->info("Issued {$issued} invoice(s), sent {$reminded} reminder(s).");

        return self::SUCCESS;
    }
}
