<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A phone or laptop seen on a business's portal, whether or not it ever bought a voucher. */
class Device extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'site_id', 'mac', 'ip', 'ap_mac', 'ssid', 'visits', 'first_seen_at', 'last_seen_at'];

    protected function casts(): array
    {
        return ['first_seen_at' => 'datetime', 'last_seen_at' => 'datetime', 'visits' => 'integer'];
    }

    /** "aa-bb-cc-dd-ee-ff", "AA:BB:..." or "aabb.ccdd.eeff" → "AABBCCDDEEFF"; null if it is not a MAC. */
    public static function normalizeMac(?string $mac): ?string
    {
        $hex = strtoupper(preg_replace('/[^0-9a-fA-F]/', '', (string) $mac));

        return strlen($hex) === 12 ? $hex : null;
    }

    public static function formatMac(string $mac): string
    {
        return implode(':', str_split($mac, 2));
    }

    /** Remember a device that opened the portal. Needs Tenant::current(). */
    public static function seen(string $mac, ?int $siteId, ?string $ip, ?string $apMac, ?string $ssid): self
    {
        $device = static::firstOrNew(['mac' => $mac]);
        $device->fill([
            'site_id' => $siteId ?? $device->site_id,
            'ip' => $ip,
            'ap_mac' => $apMac ? substr($apMac, 0, 17) : $device->ap_mac,
            'ssid' => $ssid ? substr($ssid, 0, 64) : $device->ssid,
            'visits' => $device->exists ? $device->visits + 1 : 1,
            'first_seen_at' => $device->first_seen_at ?? now(),
            'last_seen_at' => now(),
        ])->save();

        return $device;
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
