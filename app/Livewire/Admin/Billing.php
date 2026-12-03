<?php

namespace App\Livewire\Admin;

use App\Models\Tenant;
use App\Services\PaymentService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** The owner's platform subscription: plan, open invoice, paying by mobile money, history. */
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

    /** Pays the open invoice (creating one for next month if none is open). */
    public function pay(PaymentService $payments): void
    {
        $this->validate(['phone' => ['required', 'regex:/^(0|255)[67]\d{8}$/']]);

        try {
            $invoice = $payments->payInvoice(Tenant::current()->openInvoice(), $this->phone);
            $this->pendingInvoiceId = $invoice->id;
            $this->message = 'Check your phone and approve the payment prompt.';
        } catch (ValidationException $e) {
            $this->message = collect($e->errors())->flatten()->first();
        } catch (\Throwable $e) {
            report($e);
            $this->message = 'Could not reach the payment network. Please try again.';
        }
    }

    /** Polled while a payment prompt is out. */
    public function checkInvoice(): void
    {
        $invoice = $this->pendingInvoiceId ? Tenant::current()->invoices()->find($this->pendingInvoiceId) : null;

        if ($invoice?->status === 'paid') {
            $this->pendingInvoiceId = null;
            $this->message = 'Payment received. Thank you!';
        }
    }

    public function render()
    {
        $tenant = Tenant::current()->fresh('plan');

        return view('livewire.admin.billing', [
            'tenant' => $tenant,
            'open' => $tenant->invoices()->where('status', 'open')->latest('id')->first(),
            'invoices' => $tenant->invoices()->where('status', '!=', 'open')->latest('id')->limit(12)->get(),
            'sitesUsed' => \App\Models\Site::count(),
        ]);
    }
}
