<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/** Every action a super admin takes (sign-in, create, suspend, extend, open as owner). */
class SuperAuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['super_admin_id', 'tenant_id', 'action', 'meta', 'ip'];

    protected function casts(): array
    {
        return ['meta' => 'array', 'created_at' => 'datetime'];
    }

    public static function record(string $action, ?Tenant $tenant = null, array $meta = []): void
    {
        static::create([
            'super_admin_id' => Auth::guard('super')->id(),
            'tenant_id' => $tenant?->id,
            'action' => $action,
            'meta' => $meta ?: null,
            'ip' => request()->ip(),
        ]);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'super_admin_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
