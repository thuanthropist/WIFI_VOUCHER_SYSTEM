<?php

namespace App\Livewire\Super;

use App\Models\Payment;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\SuperAuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Every WiFi business: sites, sales, subscription; create, extend, suspend, open as owner. */
#[Layout('layouts.super')]
class Tenants extends Component
{
    public bool $showCreate = false;

    public string $business = '';

    public string $phone = '';

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $trialDays = '';

    public function openCreate(): void
    {
        $this->reset(['business', 'phone', 'name', 'email', 'password']);
        $this->trialDays = (string) config('services.subscription.trial_days');
        $this->resetErrorBag();
        $this->showCreate = true;
    }

    /** A super admin opens a business for a client (e.g. after a sales call). */
    public function create(): void
    {
        $data = $this->validate([
            'business' => 'required|string|max:120',
            'phone' => ['required', 'regex:/^(0|255)[67]\d{8}$/'],
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', Password::defaults()],
            'trialDays' => 'required|integer|min:0|max:365',
        ]);

        $owner = Tenant::openBusiness($data['business'], $data['phone'], $data['name'], $data['email'], $data['password'], (int) $data['trialDays']);
        SuperAuditLog::record('tenant.created', $owner->tenant, ['owner' => $owner->email, 'trial_days' => (int) $data['trialDays']]);

        $this->showCreate = false;
        session()->flash('status', "{$data['business']} created. Give the owner their email and password.");
    }

    public function extend(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        $tenant->extendOneMonth();
        SuperAuditLog::record('tenant.extended', $tenant, ['paid_until' => $tenant->paid_until->toDateString()]);
    }

    public function changePlan(int $tenantId, int $planId): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        $plan = SubscriptionPlan::findOrFail($planId);
        $tenant->update(['subscription_plan_id' => $plan->id]);
        SuperAuditLog::record('tenant.plan_changed', $tenant, ['plan' => $plan->name]);
    }

    /** Raises (or shows) the open invoice for next month at today's sites × plan price. */
    public function issueInvoice(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        $invoice = $tenant->openInvoice();
        SuperAuditLog::record('invoice.issued', $tenant, ['invoice' => $invoice->id, 'amount' => (int) $invoice->amount]);
        session()->flash('status', "Invoice #{$invoice->id} for {$tenant->name}: ".number_format($invoice->amount).' TZS. Find it under Invoices.');
    }

    public function toggleSuspended(int $tenantId): void
    {
        $tenant = Tenant::findOrFail($tenantId);
        abort_if($tenant->is_platform, 403);
        $tenant->update(['status' => $tenant->status === 'active' ? 'suspended' : 'active']);
        SuperAuditLog::record($tenant->status === 'active' ? 'tenant.reactivated' : 'tenant.suspended', $tenant);
    }

    /**
     * "Open as owner": signs the browser in as the business's first admin to
     * help them, while the super admin session stays. Logged, and the admin
     * panel shows a banner with a way back.
     */
    public function openAsOwner(int $tenantId)
    {
        $tenant = Tenant::findOrFail($tenantId);
        $owner = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)
            ->where('role', 'admin')->where('is_active', true)->orderBy('id')->first();

        if (! $owner) {
            session()->flash('status', "{$tenant->name} has no active admin to open as.");

            return null;
        }

        Auth::guard('web')->login($owner);
        session()->put('impersonated_by', Auth::guard('super')->id());
        SuperAuditLog::record('tenant.opened_as_owner', $tenant, ['owner' => $owner->email]);

        return $this->redirectRoute('admin.dashboard');
    }

    public function render()
    {
        $sites = Site::withoutGlobalScopes()->where('is_active', true)->selectRaw('tenant_id, count(*) as n')->groupBy('tenant_id')->pluck('n', 'tenant_id');
        $sales = Payment::withoutGlobalScopes()->where('status', 'confirmed')->where('paid_at', '>=', now()->startOfMonth())
            ->selectRaw('tenant_id, sum(amount) as total')->groupBy('tenant_id')->pluck('total', 'tenant_id');

        return view('livewire.super.tenants', [
            'tenants' => Tenant::orderByDesc('created_at')->get(),
            'plans' => SubscriptionPlan::orderBy('sort_order')->orderBy('id')->get(),
            'sites' => $sites,
            'sales' => $sales,
        ]);
    }
}
