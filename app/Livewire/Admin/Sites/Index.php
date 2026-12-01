<?php

namespace App\Livewire\Admin\Sites;

use App\Models\Site;
use Illuminate\Support\Str;
use Livewire\Attributes\Validate;
use App\Livewire\Concerns\RendersInPanel;
use Livewire\Component;
use Livewire\WithFileUploads;

class Index extends Component
{
    use RendersInPanel, WithFileUploads;

    public bool $showModal = false;

    /** Site whose router set-up instructions are open. */
    public ?int $setupId = null;

    public ?int $editingId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:255')]
    public string $location = '';

    #[Validate('required|ip')]
    public string $radius_nas_ip = '';

    #[Validate('required|string|max:255')]
    public string $shared_secret = '';

    #[Validate('required|in:mikrotik,omada,unifi,openwrt')]
    public string $device_vendor = 'mikrotik';

    #[Validate('nullable|url|max:255')]
    public string $login_url = '';

    #[Validate('nullable|string|max:20')]
    public string $omada_auth_type = '';

    #[Validate(['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'])]
    public string $brand_color = '';

    #[Validate('nullable|string|max:160')]
    public string $welcome_message = '';

    #[Validate('nullable|image|mimes:png,jpg,jpeg,webp|max:512')]
    public $logo = null;

    public ?string $logo_path = null;

    public bool $is_active = true;

    public function create(): void
    {
        $this->resetForm();
        $this->shared_secret = Str::random(32);
        $this->showModal = true;
    }

    public function edit(int $siteId): void
    {
        $site = Site::findOrFail($siteId);

        $this->editingId = $site->id;
        $this->name = $site->name;
        $this->location = (string) $site->location;
        $this->radius_nas_ip = $site->radius_nas_ip;
        $this->shared_secret = $site->shared_secret;
        $this->device_vendor = $site->device_vendor;
        $this->login_url = (string) $site->login_url;
        $this->omada_auth_type = (string) $site->omada_auth_type;
        $this->brand_color = (string) $site->brand_color;
        $this->welcome_message = (string) $site->welcome_message;
        $this->logo_path = $site->logo_path;
        $this->is_active = $site->is_active;

        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetForm();
    }

    public function regenerateSecret(): void
    {
        $this->shared_secret = Str::random(32);
    }

    public function save(): void
    {
        $this->validate(['radius_nas_ip' => ['required', 'ip', \Illuminate\Validation\Rule::unique('sites', 'radius_nas_ip')->ignore($this->editingId)]]);
        $data = $this->validate();

        if (! $this->editingId && ! \App\Models\Tenant::current()->canAddSite()) {
            $this->addError('name', 'Your plan allows '.\App\Models\Tenant::current()->plan->max_sites.' site(s). Ask us to upgrade your plan to add more.');

            return;
        }
        $data['is_active'] = $this->is_active;
        $data['location'] = $this->location !== '' ? $this->location : null;
        $data['login_url'] = $this->login_url !== '' ? $this->login_url : null;
        $data['omada_auth_type'] = $this->omada_auth_type !== '' ? $this->omada_auth_type : null;
        $data['brand_color'] = $this->brand_color !== '' ? $this->brand_color : null;
        $data['welcome_message'] = $this->welcome_message !== '' ? $this->welcome_message : null;
        unset($data['logo']);

        // Served from this app's own host, so it loads inside the walled garden.
        if ($this->logo) {
            $data['logo_path'] = $this->logo->store('logos', 'public');
        }

        $site = Site::updateOrCreate(['id' => $this->editingId], $data);
        $site->syncRadiusNasEntry();

        $this->showModal = false;
        $this->resetForm();
    }

    public function delete(int $siteId): void
    {
        Site::findOrFail($siteId)->delete();
    }

    protected function resetForm(): void
    {
        $this->reset(['editingId', 'name', 'location', 'radius_nas_ip', 'shared_secret', 'login_url', 'omada_auth_type', 'brand_color', 'welcome_message', 'logo', 'logo_path']);
        $this->device_vendor = 'mikrotik';
        $this->is_active = true;
        $this->resetErrorBag();
    }

    public function render()
    {
        return $this->panel(view('livewire.admin.sites.index', [
            'sites' => Site::orderBy('name')->get(),
            'setupSite' => $this->setupId ? Site::find($this->setupId) : null,
            // The only host a not-yet-paid customer must reach: the portal (assets are served from it too, no CDNs).
            'portalHost' => parse_url((string) \App\Models\Tenant::current()?->portalUrl(), PHP_URL_HOST),
        ]));
    }
}
