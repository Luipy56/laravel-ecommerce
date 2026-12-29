<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Support\AdminLoginGuard;
use Illuminate\Console\Command;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Validator;

class AdminSetPasswordCommand extends Command
{
    protected $signature = 'admin:set-password {username : Admin username} {--password= : New password (prompted when omitted)}';

    protected $description = 'Set an admin password (operator recovery; never use the published default on staging or production)';

    public function handle(): int
    {
        $username = (string) $this->argument('username');
        $admin = Admin::query()->where('username', $username)->first();
        if (! $admin) {
            $this->error('Admin not found.');

            return self::FAILURE;
        }

        $password = $this->option('password');
        if (! is_string($password) || $password === '') {
            $password = (string) $this->secret('New password');
            $confirm = (string) $this->secret('Confirm password');
            if ($password !== $confirm) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'max:255', Password::defaults()]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if (AdminLoginGuard::shouldRejectPassword($password)) {
            $this->error('That password is not allowed in this environment.');

            return self::FAILURE;
        }

        $admin->password = $password;
        $admin->save();

        $this->info('Password updated.');

        return self::SUCCESS;
    }
}
