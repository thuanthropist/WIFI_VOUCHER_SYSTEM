<?php

namespace App\Services;

use App\Contracts\PaymentGatewayContract;
use App\Models\Tenant;
use Illuminate\Support\Arr;
use RuntimeException;
use App\Services\PaymentGateways\AzampayGateway;
use App\Services\PaymentGateways\ClickPesaGateway;
use App\Services\PaymentGateways\SelcomGateway;
use Illuminate\Support\Manager;

/**
 * Resolves the active PaymentGatewayContract driver from config('services.payment.default'),
 * following the same "driver manager" pattern Laravel uses for cache/session/queue.
 * Swapping gateways (or adding a new aggregator) never touches PaymentService or
 * the controller — only a new driver class + a create*Driver method here.
 */
class PaymentGatewayManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return $this->config->get('services.payment.default', 'selcom');
    }

    /** Gateway name customer payments for this tenant go through. */
    public function nameFor(?Tenant $tenant): string
    {
        return (! $tenant || $tenant->is_platform) ? $this->getDefaultDriver() : (string) $tenant->gateway;
    }

    /**
     * The driver that charges this tenant's customers. Owners use their own
     * gateway account so money goes straight to them; only the platform owner
     * uses the .env keys. Platform secrets are never used as fallbacks.
     */
    public function forTenant(?Tenant $tenant): PaymentGatewayContract
    {
        if (! $tenant || $tenant->is_platform) {
            return $this->driver();
        }

        $name = $tenant->gateway;
        $own = array_filter((array) $tenant->gateway_config, 'filled');

        if (! $name || ! $own) {
            throw new RuntimeException("Tenant {$tenant->id} has not set up a payment gateway.");
        }

        $config = Arr::only((array) $this->config->get("services.{$name}", []), ['base_url', 'checkout_url']) + $own;

        return match ($name) {
            'selcom' => new SelcomGateway($config),
            'clickpesa' => new ClickPesaGateway($config),
            'azampay' => new AzampayGateway($config),
            default => throw new RuntimeException("Unknown gateway {$name}."),
        };
    }

    /** Credential fields each gateway needs from an owner (shown in Settings). */
    public static function credentialFields(): array
    {
        return [
            'selcom' => ['vendor_id' => 'Vendor ID', 'api_key' => 'API key', 'api_secret' => 'API secret'],
            'clickpesa' => ['client_id' => 'Client ID', 'api_key' => 'API key', 'webhook_secret' => 'Webhook secret'],
            'azampay' => ['app_name' => 'App name', 'client_id' => 'Client ID', 'client_secret' => 'Client secret', 'webhook_secret' => 'Webhook secret'],
        ];
    }

    public function createSelcomDriver(): PaymentGatewayContract
    {
        return new SelcomGateway($this->config->get('services.selcom', []));
    }

    public function createClickpesaDriver(): PaymentGatewayContract
    {
        return new ClickPesaGateway($this->config->get('services.clickpesa', []));
    }

    public function createAzampayDriver(): PaymentGatewayContract
    {
        return new AzampayGateway($this->config->get('services.azampay', []));
    }
}
