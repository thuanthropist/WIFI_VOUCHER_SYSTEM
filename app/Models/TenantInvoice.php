<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A monthly platform fee a tenant pays (sites_count × price per site), via the platform's own gateway. */
class TenantInvoice extends Model
{
    protected $fillable = [
        'tenant_id', 'sites_count', 'amount', 'currency', 'phone_number',
        'gateway', 'gateway_reference', 'gateway_transaction_id', 'status', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /** Atomic like Payment::markConfirmed(): only one caller gets true, so a month is added once. */
    public function markConfirmed(?string $transactionId = null): bool
    {
        $changed = static::whereKey($this->id)->where('status', '!=', 'confirmed')->update([
            'status' => 'confirmed',
            'gateway_transaction_id' => $transactionId,
            'paid_at' => now(),
        ]) === 1;

        $this->refresh();

        if ($changed) {
            $this->tenant->extendOneMonth();
        }

        return $changed;
    }
}
