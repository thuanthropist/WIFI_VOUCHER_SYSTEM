<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A WiFi business on the platform. Tenant::current() is the tenant whose data
 * queries are limited to (set per request by SetCurrentTenant, by the portal
 * from its site, and by jobs from their payment). Null = no limit (console).
 */
class Tenant extends Model
{
    /** Days a tenant keeps selling after paid_until before the portal stops. */
    public const GRACE_DAYS = 3;

    protected static ?Tenant $current = null;

    protected $fillable = ['name', 'slug', 'phone', 'status', 'paid_until', 'subscription_plan_id', 'is_platform', 'gateway', 'gateway_config'];

    protected $hidden = ['gateway_config'];

    /** Same as the column default, so a just-created tenant is not treated as suspended before it is re-read. */
    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return [
            'paid_until' => 'datetime',
            'is_platform' => 'boolean',
            'gateway_config' => 'encrypted:array',
        ];
    }

    public static function current(): ?self
    {
        return static::$current;
    }

    public static function currentId(): ?int
    {
        return static::$current?->id;
    }

    public static function setCurrent(?self $tenant): void
    {
        static::$current = $tenant;
    }

    /** Can this tenant's portal sell vouchers right now? */
    public function canSell(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }

        return $this->is_platform
            || ($this->paid_until && $this->paid_until->copy()->addDays(self::GRACE_DAYS)->isFuture());
    }

    public function billableSites(): int
    {
        return max(1, Site::withoutGlobalScopes()->where('tenant_id', $this->id)->where('is_active', true)->count());
    }

    public function pricePerSite(): int
    {
        return (int) ($this->plan?->price_per_site ?? config('services.subscription.price_per_site'));
    }

    public function monthlyFee(): float
    {
        return $this->billableSites() * $this->pricePerSite();
    }

    /** Whether the plan's site limit allows one more site. */
    public function canAddSite(): bool
    {
        $max = $this->plan?->max_sites;

        return ! $max || Site::withoutGlobalScopes()->where('tenant_id', $this->id)->count() < $max;
    }

    /** The unpaid invoice for the next month, created at today's fee if there is none. */
    public function openInvoice(): TenantInvoice
    {
        return $this->invoices()->where('status', 'open')->latest('id')->first()
            ?? $this->invoices()->create([
                'subscription_plan_id' => $this->subscription_plan_id,
                'sites_count' => $this->billableSites(),
                'amount' => $this->monthlyFee(),
                'currency' => 'TZS',
                'status' => 'open',
                'due_at' => $this->paid_until && $this->paid_until->isFuture() ? $this->paid_until : now(),
            ]);
    }

    /** Adds one month from whichever is later: now or the current paid_until. */
    public function extendOneMonth(): void
    {
        $from = $this->paid_until && $this->paid_until->isFuture() ? $this->paid_until : now();
        $this->update(['paid_until' => $from->copy()->addMonth()]);
    }

    /**
     * Opens a new WiFi business with its first admin and a free trial.
     * Used by public sign-up and by a super admin creating one for a client.
     */
    public static function openBusiness(string $business, string $phone, string $name, string $email, string $password, ?int $trialDays = null): User
    {
        return DB::transaction(function () use ($business, $phone, $name, $email, $password, $trialDays) {
            $base = Str::slug($business) ?: 'wifi';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }

            $plan = SubscriptionPlan::default();

            $tenant = static::create([
                'name' => $business,
                'slug' => $slug,
                'phone' => $phone,
                'subscription_plan_id' => $plan?->id,
                'paid_until' => now()->addDays($trialDays ?? $plan?->trial_days ?? config('services.subscription.trial_days')),
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => 'admin',
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        });
    }

    /** Where its customers buy WiFi: its own subdomain when TENANT_DOMAIN is set. */
    public function portalUrl(): string
    {
        return $this->url('/portal');
    }

    /** A page at this business's own address: slug.TENANT_DOMAIN (keeping APP_URL's scheme and port), or the shared app URL. */
    public function url(string $path = '/'): string
    {
        $domain = config('app.tenant_domain');

        if (! $domain) {
            return url($path);
        }

        $url = parse_url((string) config('app.url'));
        $scheme = $url['scheme'] ?? 'https';
        $port = isset($url['port']) ? ':'.$url['port'] : '';

        return "{$scheme}://{$this->slug}.{$domain}{$port}".$path;
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(TenantInvoice::class);
    }
}
