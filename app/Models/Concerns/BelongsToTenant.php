<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Limits every query to Tenant::current() and stamps new rows with it, so one
 * owner never sees or edits another owner's data. With no current tenant
 * (console commands, webhooks) queries are not limited.
 */
trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            if ($id = Tenant::currentId()) {
                $query->where($query->getModel()->qualifyColumn('tenant_id'), $id);
            }
        });

        static::creating(function ($model) {
            $model->tenant_id ??= Tenant::currentId();
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
