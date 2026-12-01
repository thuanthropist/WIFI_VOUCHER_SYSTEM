<?php

namespace App\Services;

use App\Models\TenantInvoice;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** Tells a WiFi owner an invoice is waiting: SMS to the business phone, email to its admins. */
class InvoiceReminder
{
    public function __construct(protected Sms $sms)
    {
    }

    public function send(TenantInvoice $invoice): void
    {
        $tenant = $invoice->tenant;
        $due = $invoice->due_at?->format('d/m/Y') ?? now()->format('d/m/Y');
        $text = "{$tenant->name}: subscription invoice #{$invoice->id} of ".number_format($invoice->amount)." {$invoice->currency} is due {$due}. "
            .'Pay in Admin > Billing to keep your WiFi portal selling.';

        if ($tenant->phone) {
            $this->sms->send($tenant->phone, $text);
        }

        User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('role', 'admin')->where('is_active', true)
            ->pluck('email')
            ->each(fn ($email) => Mail::raw($text, fn ($m) => $m->to($email)->subject("Invoice #{$invoice->id} due {$due}")));

        $invoice->update(['reminded_at' => now()]);
    }
}
