<?php

namespace App\Livewire\Admin;

use App\Models\Tenant;
use App\Models\TenantInvoice;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The owner's platform subscription: what they owe (active sites × price) and paying it by mobile money. */
#[Layout('layouts.admin')]
class Billing extends Component
{
    public string $phone = '';

    public ?int $pendingInvoiceId = null;

    public ?string $message = null;

    public function mount(): void
    {
        abort_if(Tenant::current()->is_platform, 404);

        $this->phone = (string) Tenant::current()->phone;
    }

    public function pay(PaymentService $payments): void
    {
        $this->validate(['phone' => ['required', 'regex:/^(0|255)[67]\d{8}$/']]);

        try {
            $invoice = $payments->initiateSubscription(Tenant::current(), $this->phone);
            $this->pendingInvoiceId = $invoice->id;
            $this->message = 'Check your phone and approve the payment prompt.';
        } catch (ValidationException $e) {
            $this->message = collect($e->errors())->flatten()->first();
        } catch (\Throwable $e) {
            report($e);
            $this->message = 'Could not reach the payment network. Please try again.';
        }
    }

    /** Polled while an invoice is pending. */
    public function checkInvoice(): void
    {
        $invoice = $this->pendingInvoiceId ? TenantInvoice::where('tenant_id', Tenant::currentId())->find($this->pendingInvoiceId) : null;

        if ($invoice?->status === 'confirmed') {
            $this->pendingInvoiceId = null;
            $this->message = 'Payment received. Thank you!';
        } elseif ($invoice?->status === 'failed') {
            $this->pendingInvoiceId = null;
            $this->message = 'The payment was not completed.';
        }
    }

    public function render()
    {
        $tenant = Tenant::current()->fresh();

        return view('livewire.admin.billing', [
            'tenant' => $tenant,
            'invoices' => $tenant->invoices()->latest()->limit(12)->get(),
        ]);
    }
}
