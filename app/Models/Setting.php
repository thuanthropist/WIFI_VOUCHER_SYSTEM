<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $tenantId = Tenant::currentId();

        return Cache::rememberForever("setting:{$tenantId}:{$key}", fn () => static::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenantId)->where('key', $key)->value('value') ?? $default);
    }

    public static function set(string $key, mixed $value): void
    {
        $tenantId = Tenant::currentId();
        static::withoutGlobalScope('tenant')->updateOrCreate(['tenant_id' => $tenantId, 'key' => $key], ['value' => $value]);
        Cache::forget("setting:{$tenantId}:{$key}");
    }

    public static function all_defaults(): array
    {
        return [
            'app_name' => config('app.name'),
            'support_phone' => '',
            'support_email' => '',
            'currency' => 'TZS',
            'voucher_redeem_multiplier' => '3',
            'default_site_id' => '',
            'portal_locale' => 'sw',
        ];
    }
}
