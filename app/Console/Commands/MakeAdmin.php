<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class MakeAdmin extends Command
{
    protected $signature = 'safedeal:make-admin {email : Email of the admin account}';

    protected $description = 'Create an admin account, or make an existing user an admin';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('That is not a valid email address.');

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $this->info("Found existing user {$user->email}.");
            if (! $this->confirm('Make this user an admin?', true)) {
                return self::SUCCESS;
            }
            if ($this->confirm('Also set a new password?', false)) {
                $user->password = $this->askPassword();
            }
        } else {
            $user = new User;
            $user->name = $this->ask('Name', 'Admin');
            $user->email = $email;
            $user->password = $this->askPassword();
        }

        $user->is_admin = true;
        $user->save();

        $this->info("Done. {$user->email} can now log in at /admin");

        return self::SUCCESS;
    }

    private function askPassword(): string
    {
        while (true) {
            $password = (string) $this->secret('Password (at least 8 characters)');

            if (strlen($password) < 8) {
                $this->error('Use at least 8 characters.');

                continue;
            }

            if ($password !== (string) $this->secret('Type the password again')) {
                $this->error('The two passwords do not match.');

                continue;
            }

            return $password;
        }
    }
}
