<?php

namespace App\Livewire\Admin\Platform;

use App\Models\Payment;
use App\Models\Tenant;
use App\Models\TenantInvoice;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Super admin's home: the platform's own business (owners, subscription income, who needs to pay). */
#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function render()
    {
        $owners = Tenant::where('is_platform', false)->get();
        $monthStart = now()->startOfMonth();

        return view('livewire.admin.platform.dashboard', [
            'ownersCount' => $owners->count(),
            'sellingCount' => $owners->filter->canSell()->count(),
            'newThisMonth' => $owners->where('created_at', '>=', $monthStart)->count(),
            // Expected monthly income if every selling owner renews at today's site count.
            'expectedMonthly' => $owners->filter->canSell()->sum(fn (Tenant $t) => $t->monthlyFee()),
            'subscriptionIncome' => TenantInvoice::where('status', 'confirmed')->where('paid_at', '>=', $monthStart)->sum('amount'),
            'customerSales' => Payment::withoutGlobalScopes()->where('status', 'confirmed')->where('paid_at', '>=', $monthStart)->sum('amount'),
            'attention' => $owners
                ->filter(fn (Tenant $t) => ! $t->canSell() || $t->paid_until?->lt(now()->addDays(7)))
                ->sortBy('paid_until')
                ->values(),
            'recentInvoices' => TenantInvoice::with('tenant')->where('status', 'confirmed')->latest('paid_at')->limit(8)->get(),
        ]);
    }
}
