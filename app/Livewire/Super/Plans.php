<?php

namespace App\Livewire\Super;

use App\Models\SubscriptionPlan;
use App\Models\SuperAuditLog;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Subscription packages WiFi owners pay for: price per site, site limit, free trial. */
#[Layout('layouts.super')]
class Plans extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $price_per_site = '';

    public string $max_sites = '';

    public string $trial_days = '14';

    public string $sort_order = '0';

    public bool $is_active = true;

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'price_per_site', 'max_sites']);
        $this->trial_days = '14';
        $this->sort_order = '0';
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $plan = SubscriptionPlan::findOrFail($id);
        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->price_per_site = (string) $plan->price_per_site;
        $this->max_sites = (string) $plan->max_sites;
        $this->trial_days = (string) $plan->trial_days;
        $this->sort_order = (string) $plan->sort_order;
        $this->is_active = $plan->is_active;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:60',
            'price_per_site' => 'required|integer|min:0',
            'max_sites' => 'nullable|integer|min:1',
            'trial_days' => 'required|integer|min:0|max:365',
            'sort_order' => 'required|integer|min:0',
        ]);
        $data['max_sites'] = $this->max_sites !== '' ? $this->max_sites : null;
        $data['is_active'] = $this->is_active;

        $plan = SubscriptionPlan::updateOrCreate(['id' => $this->editingId], $data);
        SuperAuditLog::record($this->editingId ? 'plan.updated' : 'plan.created', null, ['plan' => $plan->name, 'price_per_site' => $plan->price_per_site]);

        $this->showModal = false;
    }

    public function delete(int $id): void
    {
        $plan = SubscriptionPlan::withCount('tenants')->findOrFail($id);

        if ($plan->tenants_count > 0) {
            session()->flash('status', "{$plan->name} is used by {$plan->tenants_count} business(es): move them to another plan or hide it instead.");

            return;
        }

        $plan->delete();
        SuperAuditLog::record('plan.deleted', null, ['plan' => $plan->name]);
    }

    public function render()
    {
        return view('livewire.super.plans', [
            'plans' => SubscriptionPlan::withCount('tenants')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }
}
