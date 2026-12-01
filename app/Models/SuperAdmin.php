<?php

namespace App\Models;

use App\Support\Totp;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/** Platform owner: signs in at /super with its own guard and an authenticator code, never belongs to a WiFi business. */
class SuperAdmin extends Authenticatable
{
    protected $fillable = ['name', 'email', 'password', 'last_login_at'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /** Turns on 2FA and returns 8 one-time recovery codes (shown once; only hashes are kept). */
    public function enableTwoFactor(string $secret, int $step): array
    {
        $codes = collect(range(1, 8))->map(fn () => Str::lower(Str::random(4).'-'.Str::random(4)))->all();

        $this->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => array_map(fn ($c) => hash('sha256', $c), $codes),
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        return $codes;
    }

    public function disableTwoFactor(): void
    {
        $this->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null])->save();
    }

    /** An authenticator code (once per 30s step) or an unused recovery code (then spent). */
    public function passTwoFactor(string $input): bool
    {
        if ($step = Totp::verify($this->two_factor_secret, $input, $this->two_factor_last_step)) {
            // Only move forward if no parallel request already used this or a later step.
            return static::whereKey($this->id)
                ->where(fn ($q) => $q->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $step))
                ->update(['two_factor_last_step' => $step]) === 1;
        }

        $hash = hash('sha256', Str::lower(trim($input)));
        $codes = (array) $this->two_factor_recovery_codes;

        if (in_array($hash, $codes, true)) {
            $this->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$hash]))])->save();

            return true;
        }

        return false;
    }
}
