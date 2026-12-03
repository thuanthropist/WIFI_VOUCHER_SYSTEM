<?php

namespace App\Livewire\Super;

use App\Models\SuperAuditLog;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Who in the control center did what, to which business, from where. */
#[Layout('layouts.super')]
class AuditLog extends Component
{
    use WithPagination;

    #[Url]
    public string $action = '';

    public function updatingAction(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.super.audit-log', [
            'logs' => SuperAuditLog::with(['admin', 'tenant'])
                ->when($this->action !== '', fn ($q) => $q->where('action', $this->action))
                ->latest('id')
                ->paginate(30),
            'actions' => SuperAuditLog::distinct()->orderBy('action')->pluck('action'),
        ]);
    }
}
