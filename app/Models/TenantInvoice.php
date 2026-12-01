<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One month of a tenant's subscription (sites × plan price). Stays "open"
 * until paid by mobile money (webhook) or marked paid by a super admin, or
 * is voided. Paying adds one month to the tenant.
 */
class TenantInvoice extends Model
{
    protected $fillable = [
        'tenant_id', 'subscription_plan_id', 'sites_count', 'amount', 'currency', 'phone_number',
        'gateway', 'gateway_reference', 'gateway_transaction_id', 'status', 'paid_at',
        'paid_via', 'note', 'due_at', 'reminded_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'due_at' => 'datetime', 'reminded_at' => 'datetime'];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    /**
     * Atomic like Payment::markConfirmed(): only one caller gets true, so a
     * month is added once even if a webhook and a manual payment race.
     */
    public function markConfirmed(?string $transactionId = null, string $via = 'mobile_money', ?string $note = null): bool
    {
        $changed = static::whereKey($this->id)->where('status', '!=', 'paid')->update(array_filter([
            'status' => 'paid',
            'gateway_transaction_id' => $transactionId,
            'paid_at' => now(),
            'paid_via' => $via,
            'note' => $note,
        ], fn ($v) => $v !== null)) === 1;

        $this->refresh();

        if ($changed) {
            $this->tenant->extendOneMonth();
        }

        return $changed;
    }
}
