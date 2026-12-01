<?php

namespace App\Livewire\Admin\Platform;

use App\Models\Payment;
use App\Models\Site;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Platform owner's view of every WiFi business: sites, sales, subscription, suspend/extend. */
#[Layout('layouts.admin')]
class Tenants extends Component
{
    public function extend(int $tenantId): void
    {
        Tenant::findOrFail($tenantId)->extendOneMonth();
    }

    public function toggleSuspended(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        abort_if($tenant->is_platform, 403);
        $tenant->update(['status' => $tenant->status === 'active' ? 'suspended' : 'active']);
    }

    public function render()
    {
        $sites = Site::withoutGlobalScopes()->where('is_active', true)->selectRaw('tenant_id, count(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id');
        $sales = Payment::withoutGlobalScopes()->where('status', 'confirmed')->where('paid_at', '>=', now()->startOfMonth())
            ->selectRaw('tenant_id, sum(amount) as total')->groupBy('tenant_id')->pluck('total', 'tenant_id');

        return view('livewire.admin.platform.tenants', [
            'tenants' => Tenant::orderByDesc('created_at')->get(),
            'sites' => $sites,
            'sales' => $sales,
        ]);
    }
}
