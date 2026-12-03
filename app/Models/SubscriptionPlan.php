<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A package WiFi owners subscribe to (set by the super admin). Not to be confused with Plan = a voucher a customer buys. */
class SubscriptionPlan extends Model
{
    protected $fillable = ['name', 'price_per_site', 'max_sites', 'trial_days', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['price_per_site' => 'integer', 'max_sites' => 'integer', 'trial_days' => 'integer', 'is_active' => 'boolean'];
    }

    /** The plan new sign-ups get: first active one in display order. */
    public static function default(): ?self
    {
        return static::where('is_active', true)->orderBy('sort_order')->orderBy('id')->first();
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }
}
