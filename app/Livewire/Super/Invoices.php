<?php

namespace App\Livewire\Super;

use App\Models\SuperAuditLog;
use App\Models\TenantInvoice;
use App\Services\InvoiceReminder;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Every subscription invoice: mark paid by hand (cash/bank), void, change amount, remind. */
#[Layout('layouts.super')]
class Invoices extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'open';

    /** Invoice being acted on in the modal, and what to do: paid | amount. */
    public ?int $actingId = null;

    public string $mode = '';

    public string $note = '';

    public string $amount = '';

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function start(int $id, string $mode): void
    {
        $invoice = $this->openInvoice($id);
        $this->actingId = $invoice->id;
        $this->mode = in_array($mode, ['paid', 'amount'], true) ? $mode : 'paid';
        $this->amount = (string) (int) $invoice->amount;
        $this->note = '';
        $this->resetErrorBag();
    }

    public function confirm(): void
    {
        $invoice = $this->openInvoice($this->actingId);

        if ($this->mode === 'paid') {
            $this->validate(['note' => 'required|string|max:255']);
            $invoice->markConfirmed(null, 'manual', $this->note);
            SuperAuditLog::record('invoice.marked_paid', $invoice->tenant, ['invoice' => $invoice->id, 'note' => $this->note]);
        } else {
            $this->validate(['amount' => 'required|integer|min:0', 'note' => 'required|string|max:255']);
            SuperAuditLog::record('invoice.amount_changed', $invoice->tenant, ['invoice' => $invoice->id, 'from' => (int) $invoice->amount, 'to' => (int) $this->amount, 'note' => $this->note]);
            $invoice->update(['amount' => $this->amount, 'note' => $this->note]);
        }

        $this->actingId = null;
    }

    public function void(int $id): void
    {
        $invoice = $this->openInvoice($id);
        $invoice->update(['status' => 'void']);
        SuperAuditLog::record('invoice.voided', $invoice->tenant, ['invoice' => $invoice->id]);
    }

    public function remind(int $id, InvoiceReminder $reminder): void
    {
        $invoice = $this->openInvoice($id);
        $reminder->send($invoice);
        SuperAuditLog::record('invoice.reminded', $invoice->tenant, ['invoice' => $invoice->id]);
        session()->flash('status', "Reminder sent to {$invoice->tenant->name}.");
    }

    /** Only open invoices can be changed. */
    protected function openInvoice(?int $id): TenantInvoice
    {
        return TenantInvoice::where('status', 'open')->findOrFail($id);
    }

    public function render()
    {
        return view('livewire.super.invoices', [
            'invoices' => TenantInvoice::with(['tenant', 'plan'])
                ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
                ->latest('id')
                ->paginate(25),
            'openTotal' => TenantInvoice::where('status', 'open')->sum('amount'),
            'acting' => $this->actingId ? TenantInvoice::with('tenant')->find($this->actingId) : null,
        ]);
    }
}
