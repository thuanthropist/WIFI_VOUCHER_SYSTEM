<?php

namespace App\Livewire\Admin\Settings;

use App\Models\Setting;
use App\Models\Site;
use App\Models\Tenant;
use App\Services\PaymentGatewayManager;
use Livewire\Attributes\Validate;
use App\Livewire\Concerns\RendersInPanel;
use Livewire\Component;

class Index extends Component
{
    use RendersInPanel;

    #[Validate('required|string|max:255')]
    public string $app_name = '';

    #[Validate('nullable|string|max:32')]
    public string $support_phone = '';

    #[Validate('nullable|email|max:255')]
    public string $support_email = '';

    #[Validate('required|string|size:3')]
    public string $currency = 'TZS';

    #[Validate('required|integer|min:1|max:10')]
    public string $voucher_redeem_multiplier = '3';

    #[Validate('nullable|exists:sites,id')]
    public string $default_site_id = '';

    #[Validate('required|in:sw,en')]
    public string $portal_locale = 'sw';

    /** Owner's own payment gateway (customer money goes straight to them). */
    public string $gateway = '';

    /** Secrets are never sent to the browser: empty fields keep the saved value. */
    public array $gatewayConfig = [];

    public array $gatewaySaved = [];

    public function mount(): void
    {
        $tenant = Tenant::current();
        $this->app_name = $tenant->name; // the business name, not a separate setting
        $this->gateway = (string) $tenant->gateway;
        $this->gatewaySaved = array_keys(array_filter((array) $tenant->gateway_config, 'filled'));

        $defaults = Setting::all_defaults();

        foreach ($defaults as $key => $default) {
            $this->{$key} = (string) Setting::get($key, $default);
        }
    }

    public function save(): void
    {
        $data = $this->validate();

        Tenant::current()->update(['name' => $data['app_name']]);
        unset($data['app_name']);

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        $this->saveGateway();

        $this->dispatch('settings-saved');
    }

    protected function saveGateway(): void
    {
        $tenant = Tenant::current();
        $fields = PaymentGatewayManager::credentialFields();

        if ($tenant->is_platform || $this->gateway === '') {
            return;
        }

        $this->validate(['gateway' => 'in:'.implode(',', array_keys($fields))]);

        $keep = $tenant->gateway === $this->gateway ? (array) $tenant->gateway_config : [];
        $new = array_filter(array_intersect_key($this->gatewayConfig, $fields[$this->gateway]), 'filled');

        $tenant->update(['gateway' => $this->gateway, 'gateway_config' => array_merge($keep, $new)]);

        $this->gatewayConfig = [];
        $this->gatewaySaved = array_keys(array_filter((array) $tenant->gateway_config, 'filled'));
    }

    public function render()
    {
        return $this->panel(view('livewire.admin.settings.index', [
            'sites' => Site::orderBy('name')->get(),
            'tenant' => Tenant::current(),
            'gatewayFields' => PaymentGatewayManager::credentialFields(),
        ]));
    }
}
