<?php

namespace Tests\Feature;

use App\Jobs\GenerateVoucherJob;
use App\Livewire\Portal\CaptivePortal;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RadReply;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    protected function voucher(array $plan = []): Voucher
    {
        $plan = Plan::create($plan + ['name' => '1 GB', 'price' => 1000, 'currency' => 'TZS', 'duration_minutes' => 1440]);
        $payment = Payment::create([
            'phone_number' => '0000000000', 'plan_id' => $plan->id, 'amount' => 1000, 'currency' => 'TZS',
            'gateway' => 'manual', 'gateway_reference' => (string) Str::uuid(), 'status' => 'confirmed', 'paid_at' => now(),
        ]);
        GenerateVoucherJob::dispatchSync($payment);

        return $payment->fresh('voucher')->voucher;
    }

    public function test_data_plan_writes_mikrotik_limit_and_expires_when_used_up(): void
    {
        $voucher = $this->voucher(['data_limit_mb' => 5120]); // 5 GB, needs gigawords

        $limits = RadReply::where('username', $voucher->code)->pluck('value', 'attribute');
        $this->assertSame((string) (5368709120 % 4294967296), $limits['Mikrotik-Total-Limit']);
        $this->assertSame('1', $limits['Mikrotik-Total-Limit-Gigawords']);

        DB::table('radacct')->insert([
            'acctsessionid' => 's1', 'acctuniqueid' => 'u1', 'username' => $voucher->code, 'nasipaddress' => '10.0.0.1',
            'calledstationid' => '', 'callingstationid' => '', 'acctstarttime' => now()->subMinutes(10),
            'acctinputoctets' => 1_000_000_000, 'acctoutputoctets' => 4_400_000_000,
        ]);

        $this->artisan('radius:sync-voucher-sessions')->assertSuccessful();
        $this->assertSame('expired', $voucher->fresh()->status);
    }

    public function test_health_check_alerts_admin_once_for_stuck_queue(): void
    {
        config(['queue.default' => 'database', 'mail.admin_report_address' => 'boss@example.test']);
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subMinutes(10)->getTimestamp(), 'created_at' => now()->subMinutes(10)->getTimestamp()]);

        $this->artisan('monitor:health')->expectsOutputToContain('1 problem')->assertSuccessful();
        $this->artisan('monitor:health')->assertSuccessful();

        // MAIL_MAILER=array in tests; the second run is within the hour, so no repeat email.
        $sent = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString('Queue worker is not running', $sent[0]->getOriginalMessage()->getSubject());
    }

    public function test_backup_dumps_gzips_and_uploads(): void
    {
        Storage::fake('offsite');
        config(['filesystems.backup_disk' => 'offsite']);
        Process::fake(function ($process) {
            File::put(storage_path('app/backups/dump.sql'), 'CREATE TABLE x;');

            return Process::result();
        });

        $default = config('database.default');
        config(['database.default' => 'mysql']);
        $this->artisan('backup:database')->assertSuccessful();
        config(['database.default' => $default]);

        $this->assertCount(1, Storage::disk('offsite')->files('backups'));
        $local = File::glob(storage_path('app/backups/*.sql.gz'));
        $this->assertSame('CREATE TABLE x;', gzdecode(File::get(end($local))));
        File::delete($local);
    }

    public function test_print_page_shows_codes_with_qr_and_portal_opens_code_from_qr(): void
    {
        $user = User::factory()->create();
        \App\Models\Tenant::setCurrent($user->tenant); // voucher belongs to the user's business
        $voucher = $this->voucher();
        \App\Models\Tenant::setCurrent(null);

        $this->actingAs($user)
            ->get(route('admin.vouchers.print', ['codes' => $voucher->code]))
            ->assertOk()
            ->assertSee($voucher->code)
            ->assertSee('<svg', false);

        Livewire::withQueryParams(['code' => strtolower($voucher->code)])
            ->test(CaptivePortal::class)
            ->assertSet('activeTab', 'redeem')
            ->assertSet('redeemResult.code', $voucher->code);
    }
}
