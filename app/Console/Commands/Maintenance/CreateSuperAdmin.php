<?php

namespace App\Console\Commands\Maintenance;

use App\Models\SuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Creates (or resets the password of) a control center login. There is no sign-up page for these on purpose. */
class CreateSuperAdmin extends Command
{
    protected $signature = 'super:create {email} {--name=Platform Admin} {--reset-2fa : Lost phone: turn 2FA off so it is set up again at next sign-in} {--clear-ip-allowlist : Locked out by the IP allowlist}';

    protected $description = 'Create a super admin (control center at /super), or reset its password';

    public function handle(): int
    {
        if ($this->option('clear-ip-allowlist')) {
            \App\Models\Setting::set('super_ip_allowlist', '');
            $this->info('IP allowlist cleared.');
        }

        if ($this->option('reset-2fa')) {
            $admin = SuperAdmin::where('email', $this->argument('email'))->firstOrFail();
            $admin->disableTwoFactor();
            $this->info("Two-step sign in reset for {$admin->email}; they set it up again at next sign-in.");

            return self::SUCCESS;
        }

        if ($this->option('clear-ip-allowlist') && ! $this->confirm('Also set a new password?', false)) {
            return self::SUCCESS;
        }

        $password = $this->secret('Password (min 8 characters)');

        $validator = Validator::make(
            ['email' => $this->argument('email'), 'password' => $password],
            ['email' => 'required|email', 'password' => ['required', Password::min(8)]]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $admin = SuperAdmin::updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->option('name'), 'password' => $password]
        );

        $this->info(($admin->wasRecentlyCreated ? 'Created' : 'Updated')." super admin {$admin->email}. Sign in at ".route('super.login'));

        return self::SUCCESS;
    }
}
