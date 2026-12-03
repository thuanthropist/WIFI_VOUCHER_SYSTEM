<?php

namespace App\Livewire\Super;

use App\Models\Payment;
use App\Models\RadCheck;
use App\Models\RadReply;
use App\Models\Nas;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\SuperAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One business: overview, edit everything about it, or delete it with all its data. */
#[Layout('layouts.super')]
class TenantShow extends Component
{
    #[Locked]
    public int $tenantId;

    public string $name = '';

    public string $slug = '';

    public string $phone = '';

    public string $status = 'active';

    public string $paidUntil = '';

    public string $planId = '';

    public bool $showDelete = false;

    public string $confirmSlug = '';

    public function mount(): void
    {
        $tenant = Tenant::current();
        $this->tenantId = $tenant->id;
        $this->name = $tenant->name;
        $this->slug = $tenant->slug;
        $this->phone = (string) $tenant->phone;
        $this->status = $tenant->status;
        $this->paidUntil = (string) $tenant->paid_until?->format('Y-m-d');
        $this->planId = (string) $tenant->subscription_plan_id;
    }

    public function save(): void
    {
        $tenant = Tenant::findOrFail($this->tenantId);

        $data = $this->validate([
            'name' => 'required|string|max:120',
            'slug' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('tenants', 'slug')->ignore($tenant->id)],
            'phone' => ['nullable', 'regex:/^(0|255)[67]\d{8}$/'],
            'status' => 'required|in:active,suspended',
            'paidUntil' => 'nullable|date',
            'planId' => 'nullable|exists:subscription_plans,id',
        ], ['slug.regex' => 'Lowercase letters, numbers and dashes only (it becomes the web address).']);

        abort_if($tenant->is_platform && $data['status'] !== 'active', 403);

        $before = $tenant->only(['name', 'slug', 'phone', 'status', 'paid_until', 'subscription_plan_id']);
        $tenant->update([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'phone' => $data['phone'] ?: null,
            'status' => $data['status'],
            'paid_until' => $data['paidUntil'] ? \Illuminate\Support\Carbon::parse($data['paidUntil'])->endOfDay() : null,
            'subscription_plan_id' => $data['planId'] ?: null,
        ]);

        $changed = collect($tenant->getChanges())->except('updated_at')->keys()->implode(', ');
        SuperAuditLog::record('tenant.updated', $tenant, ['changed' => $changed ?: 'nothing', 'old_slug' => $before['slug']]);
        session()->flash('status', 'Business saved.');
    }

    /**
     * Deletes the business and everything it owns. Its RADIUS logins and router
     * (NAS) entries live in separate tables, so they are removed first, or its
     * customers could keep connecting.
     */
    public function delete()
    {
        $tenant = Tenant::findOrFail($this->tenantId);
        abort_if($tenant->is_platform, 403, 'The platform business cannot be deleted.');

        if ($this->confirmSlug !== $tenant->slug) {
            $this->addError('confirmSlug', 'Type the address name exactly to confirm.');

            return null;
        }

        $usernames = Voucher::withoutGlobalScopes()->where('tenant_id', $tenant->id)->pluck('radius_username');
        $nasIps = Site::withoutGlobalScopes()->where('tenant_id', $tenant->id)->pluck('radius_nas_ip');
        $counts = [
            'sites' => $nasIps->count(),
            'vouchers' => $usernames->count(),
            'payments' => Payment::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count(),
            'users' => User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->count(),
        ];

        $usernames->chunk(500)->each(function ($chunk) {
            RadCheck::whereIn('username', $chunk)->delete();
            RadReply::whereIn('username', $chunk)->delete();
        });
        Nas::whereIn('nasname', $nasIps)->delete();

        SuperAuditLog::record('tenant.deleted', $tenant, ['name' => $tenant->name, 'slug' => $tenant->slug] + $counts);
        DB::transaction(fn () => $tenant->delete()); // its rows go with it (foreign keys cascade)

        session()->flash('status', "{$tenant->name} and all its data were deleted.");

        return $this->redirectRoute('super.tenants');
    }

    public function render()
    {
        $tenant = Tenant::with('plan')->findOrFail($this->tenantId);
        $monthStart = now()->startOfMonth();

        return view('livewire.super.tenant-show', [
            'tenant' => $tenant,
            'plans' => SubscriptionPlan::orderBy('sort_order')->get(),
            'stats' => [
                'Sites' => Site::count(),
                'Staff accounts' => User::count(),
                'Vouchers (all time)' => Voucher::count(),
                'Sales this month (TZS)' => number_format(Payment::where('status', 'confirmed')->where('paid_at', '>=', $monthStart)->sum('amount')),
            ],
            'invoices' => $tenant->invoices()->latest('id')->limit(6)->get(),
            'portalUrl' => $tenant->portalUrl(),
        ]);
    }
}
