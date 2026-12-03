<?php

namespace App\Console\Commands\Maintenance;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Checks each business's own address end to end, the way a customer's phone
 * will: does <slug>.TENANT_DOMAIN resolve (wildcard DNS) to this server, and
 * does its portal answer over HTTPS with a valid certificate (wildcard SSL)?
 */
class CheckBusinessDomains extends Command
{
    protected $signature = 'domains:check {--slug= : Only this business}';

    protected $description = 'Check wildcard DNS and SSL for every business subdomain';

    public function handle(): int
    {
        $domain = config('app.tenant_domain');

        if (! $domain) {
            $this->warn('TENANT_DOMAIN is not set: businesses share one address, nothing to check.');

            return self::SUCCESS;
        }

        // Where the main domain points; every business subdomain should point there too.
        $expected = $this->resolve((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        $rows = [];
        $failures = 0;

        $tenants = Tenant::where('status', 'active')
            ->when($this->option('slug'), fn ($q, $slug) => $q->where('slug', $slug))
            ->orderBy('slug')->get();

        foreach ($tenants as $tenant) {
            $url = $tenant->portalUrl();
            $host = (string) parse_url($url, PHP_URL_HOST);
            $ips = $this->resolve($host);

            $dns = match (true) {
                ! $ips => 'FAIL: does not resolve (add DNS record *.'.$domain.')',
                $expected && ! array_intersect($ips, $expected) => 'FAIL: points to '.implode(', ', $ips).', not this server ('.implode(', ', $expected).')',
                default => 'ok '.implode(', ', $ips),
            };

            $web = 'skipped';
            if ($ips) {
                try {
                    $status = Http::timeout(8)->withOptions(['allow_redirects' => false])->get($url)->status();
                    $web = $status === 200 ? 'ok 200' : "FAIL: HTTP {$status}";
                } catch (\Throwable $e) {
                    // cURL's message names the problem: certificate not valid for this name, expired, refused...
                    $web = 'FAIL: '.str($e->getMessage())->limit(90);
                }
            }

            $failures += (str_starts_with($dns, 'FAIL') || str_starts_with($web, 'FAIL')) ? 1 : 0;
            $rows[] = [$tenant->slug, $host, $dns, $web];
        }

        $this->table(['Business', 'Host', 'DNS', 'Portal over '.parse_url((string) config('app.url'), PHP_URL_SCHEME)], $rows);

        if ($failures) {
            $this->error("{$failures} business address(es) not reachable. Customers of those businesses cannot open their portal.");

            return self::FAILURE;
        }

        $this->info('All business addresses resolve to this server and answer.');

        return self::SUCCESS;
    }

    /** IPv4 addresses for a host name, [] if it does not resolve. */
    protected function resolve(string $host): array
    {
        if ($host === '' ) {
            return [];
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        return gethostbynamel($host) ?: [];
    }
}
