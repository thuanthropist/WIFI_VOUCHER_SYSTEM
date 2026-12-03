<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'price',
        'currency',
        'duration_minutes',
        'speed_limit_mbps',
        'data_limit_mb',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'speed_limit_mbps' => 'integer',
            'data_limit_mb' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** "500 MB" / "2 GB", or null for time-only plans. */
    public function dataLabel(): ?string
    {
        if (! $this->data_limit_mb) {
            return null;
        }

        return $this->data_limit_mb >= 1024
            ? rtrim(rtrim(number_format($this->data_limit_mb / 1024, 1), '0'), '.').' GB'
            : $this->data_limit_mb.' MB';
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }
}
