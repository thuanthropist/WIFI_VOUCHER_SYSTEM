<?php

namespace App\Console\Commands\Maintenance;

use App\Models\SuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** Creates (or resets the password of) a control center login. There is no sign-up page for these on purpose. */
class CreateSuperAdmin extends Command
{
    protected $signature = 'super:create {email} {--name=Platform Admin}';

    protected $description = 'Create a super admin (control center at /super), or reset its password';

    public function handle(): int
    {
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
