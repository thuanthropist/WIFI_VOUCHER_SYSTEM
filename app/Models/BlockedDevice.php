<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A device (MAC) a business refuses on its WiFi; FreeRADIUS rejects its logins at that business's routers. */
class BlockedDevice extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'mac', 'note', 'blocked_by'];

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }
}
