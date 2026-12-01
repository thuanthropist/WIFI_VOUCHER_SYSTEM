<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\SuperAuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional: only listed IPs/ranges may even see the control center. Anyone
 * else gets a plain 404, as if it did not exist, and the attempt is logged.
 * Locked out? php artisan super:create <email> --clear-ip-allowlist
 */
class SuperIpAllowlist
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = self::parse((string) Setting::get('super_ip_allowlist', ''));

        if ($allowed && ! IpUtils::checkIp((string) $request->ip(), $allowed)) {
            SuperAuditLog::record('ip.blocked', null, ['path' => $request->path()]);
            abort(404);
        }

        return $next($request);
    }

    /** "1.2.3.4, 10.0.0.0/8\n..." → ['1.2.3.4', '10.0.0.0/8'] */
    public static function parse(string $list): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $list))));
    }
}
