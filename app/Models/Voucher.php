<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'code',
        'radius_username',
        'radius_password',
        'plan_id',
        'payment_id',
        'site_id',
        'status',
        'extra_minutes',
        'activated_at',
        'expires_at',
    ];

    protected $hidden = [
        'radius_password',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Give more connected time. An active voucher's end moves later (or, if it already
     * ran out, restarts from now) and an ended one comes back to life; an unused one
     * gets the minutes on top of its plan when first used. The new Session-Timeout
     * applies from the device's next login.
     */
    public function extend(int $minutes): void
    {
        $wasEnded = $this->status === 'expired';

        $this->extra_minutes += $minutes;
        if ($this->status === 'unused') {
            $this->expires_at = ($this->expires_at ?? now())->addMinutes($minutes); // redemption deadline
        } else {
            $this->status = 'active';
            $this->activated_at ??= now();
            $this->expires_at = ($this->expires_at && $this->expires_at->isFuture() ? $this->expires_at : now())->addMinutes($minutes);
        }
        $this->save();

        $seconds = (string) (($this->plan->duration_minutes + $this->extra_minutes) * 60);
        if ($wasEnded || ! RadCheck::where('username', $this->radius_username)->exists()) {
            RadCheck::where('username', $this->radius_username)->delete();
            RadReply::where('username', $this->radius_username)->delete();
            \App\Jobs\GenerateVoucherJob::provisionRadiusUser($this, $this->plan, $this->site);
        } else {
            RadReply::where('username', $this->radius_username)->where('attribute', 'Session-Timeout')->update(['value' => $seconds]);
        }
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
