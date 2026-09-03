<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {--name=} {--email=}';

    protected $description = 'Securely create or update a Coffee Code administrator';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Name');
        $email = $this->option('email') ?: $this->ask('Email');
        if (! is_string($name) || trim($name) === '' || mb_strlen($name) > 100) {
            $this->error('A name between 1 and 100 characters is required.');

            return self::FAILURE;
        }
        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
            $this->error('A valid email is required.');

            return self::FAILURE;
        }$password = $this->secret('Password (minimum 12 characters)');
        $confirm = $this->secret('Confirm password');
        if (strlen((string) $password) < 12 || $password !== $confirm) {
            $this->error('Passwords must match and contain at least 12 characters.');

            return self::FAILURE;
        }
        User::updateOrCreate(['email' => strtolower($email)], ['name' => trim($name), 'password' => Hash::make($password), 'role' => 'admin', 'active' => true]);
        $this->info('Administrator is ready.');

        return self::SUCCESS;
    }
}
