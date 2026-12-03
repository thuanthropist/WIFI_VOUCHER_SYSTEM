<?php

namespace App\Livewire\Super;

use App\Http\Middleware\SuperIpAllowlist;
use App\Models\Setting;
use App\Models\SuperAuditLog;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\HttpFoundation\IpUtils;

/** Platform-wide switches: who may reach the control center, and maintenance mode. */
#[Layout('layouts.super')]
class Settings extends Component
{
    public string $ipAllowlist = '';

    public bool $maintenanceOn = false;

    public string $maintenanceMessage = '';

    public function mount(): void
    {
        $this->ipAllowlist = (string) Setting::get('super_ip_allowlist', '');
        $this->maintenanceOn = Setting::get('maintenance_on') === '1';
        $this->maintenanceMessage = (string) Setting::get('maintenance_message', '');
    }

    public function save(): void
    {
        $this->validate(['maintenanceMessage' => 'nullable|string|max:300']);

        $ips = SuperIpAllowlist::parse($this->ipAllowlist);
        foreach ($ips as $ip) {
            $address = explode('/', $ip)[0];
            if (! filter_var($address, FILTER_VALIDATE_IP)) {
                $this->addError('ipAllowlist', "\"{$ip}\" is not an IP address or range.");

                return;
            }
        }
        if ($ips && ! IpUtils::checkIp((string) request()->ip(), $ips)) {
            $this->addError('ipAllowlist', 'Your own IP ('.request()->ip().') is not in the list: saving it would lock you out.');

            return;
        }

        Setting::set('super_ip_allowlist', implode("\n", $ips));
        Setting::set('maintenance_on', $this->maintenanceOn ? '1' : '0');
        Setting::set('maintenance_message', $this->maintenanceMessage);

        SuperAuditLog::record('settings.updated', null, [
            'ip_allowlist' => $ips ? implode(', ', $ips) : 'off',
            'maintenance' => $this->maintenanceOn ? 'on' : 'off',
        ]);
        session()->flash('status', 'Settings saved.');
    }

    public function render()
    {
        return view('livewire.super.settings', ['yourIp' => request()->ip()]);
    }
}
