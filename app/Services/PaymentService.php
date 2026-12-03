<?php

namespace App\Services;

use App\Jobs\GenerateVoucherJob;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\TenantInvoice;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PaymentService
{
    public function __construct(protected PaymentGatewayManager $gateways)
    {
    }

    /**
     * Create a pending Payment record and push a USSD/STK charge to the
     * customer's phone via the plan owner's own gateway account.
     */
    public function initiate(string $phoneNumber, Plan $plan, ?Site $site = null): Payment
    {
        $tenant = $plan->tenant;

        if ($tenant && ! $tenant->canSell()) {
            throw ValidationException::withMessages([
                'phone_number' => __('This WiFi service is temporarily unavailable. Please contact the owner.'),
            ]);
        }

        $this->limitPrompts($phoneNumber);

        $gatewayName = $this->gateways->nameFor($tenant);
        $driver = $this->gateways->forTenant($tenant);

        $payment = Payment::create([
            'tenant_id' => $plan->tenant_id,
            'phone_number' => $phoneNumber,
            'plan_id' => $plan->id,
            'site_id' => $site?->id,
            'amount' => $plan->price,
            'currency' => $plan->currency,
            'gateway' => $gatewayName,
            'gateway_reference' => (string) Str::uuid(),
            'status' => 'pending',
        ]);

        $result = $driver->initiate($payment);

        $payment->update([
            'gateway_reference' => $result['gateway_reference'],
            'gateway_transaction_id' => $result['transaction_id'],
            'meta' => $result['raw'],
        ]);

        return $payment;
    }

    /** A tenant pays an open subscription invoice by mobile money, through the platform's own gateway. */
    public function payInvoice(TenantInvoice $invoice, string $phoneNumber): TenantInvoice
    {
        abort_unless($invoice->status === 'open', 422, 'This invoice is not open.');

        $this->limitPrompts($phoneNumber);

        // Each prompt gets a fresh reference, so a late webhook for an older prompt still finds this invoice by its newest one only.
        $invoice->update([
            'phone_number' => $phoneNumber,
            'gateway' => $this->gateways->getDefaultDriver(),
            'gateway_reference' => (string) Str::uuid(),
        ]);

        // shortcut: drivers take a Payment, so an unsaved one carries the invoice's fields; give the contract its own DTO if more billing types appear.
        $result = $this->gateways->driver()->initiate(new Payment($invoice->only([
            'phone_number', 'amount', 'currency', 'gateway_reference',
        ])));

        $invoice->update([
            'gateway_reference' => $result['gateway_reference'],
            'gateway_transaction_id' => $result['transaction_id'],
        ]);

        return $invoice;
    }

    /**
     * Verify and process an inbound gateway webhook, for a customer payment
     * (verified with that owner's secret) or a subscription invoice (platform
     * secret). Throws if the signature does not check out.
     */
    public function handleCallback(Request $request, string $gatewayName): Payment|TenantInvoice
    {
        // Parsing needs no secrets; nothing is acted on until the signature is verified below.
        $data = $this->gateways->driver($gatewayName)->parseCallback($request);

        // A callback may only settle a record that was started on that same gateway.
        $payment = Payment::withoutGlobalScopes()->with('tenant')
            ->where('gateway_reference', $data['reference'])->where('gateway', $gatewayName)->first();

        $record = $payment ?? TenantInvoice::where('gateway_reference', $data['reference'])
            ->where('gateway', $gatewayName)->first()
            ?? throw (new ModelNotFoundException)->setModel(Payment::class);

        // Owners' payments verify with the owner's own secret; platform payments and invoices with the .env one.
        $verifier = $payment?->tenant && ! $payment->tenant->is_platform
            ? $this->gateways->forTenant($payment->tenant)
            : $this->gateways->driver($gatewayName);

        if (! $verifier->verifyWebhookSignature($request)) {
            throw new RuntimeException('Invalid payment webhook signature.');
        }

        if ($data['status'] === 'confirmed') {
            if ($record->markConfirmed($data['transaction_id']) && $payment) {
                GenerateVoucherJob::dispatch($payment);
            }
        } elseif ($data['status'] === 'failed' && $payment) {
            $payment->markFailed(); // a failed invoice prompt just leaves the invoice open to try again
        }

        return $record;
    }

    /** Stop anyone spamming USSD prompts at someone else's phone: 3 prompts per number per 10 minutes. */
    protected function limitPrompts(string $phoneNumber): void
    {
        $key = 'pay-prompt:'.substr(preg_replace('/\D/', '', $phoneNumber), -9);

        if (RateLimiter::tooManyAttempts($key, 3)) {
            throw ValidationException::withMessages([
                'phone_number' => __('Too many payment requests for this number. Try again in :minutes minutes.', [
                    'minutes' => (int) ceil(RateLimiter::availableIn($key) / 60),
                ]),
            ]);
        }

        RateLimiter::hit($key, 600);
    }
}
