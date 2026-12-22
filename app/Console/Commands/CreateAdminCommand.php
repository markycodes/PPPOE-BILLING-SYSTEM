<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create {email} {name}';

    protected $description = 'Create an administrator login';

    public function handle(): int
    {
        $email = $this->argument('email');
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Enter a valid email address.');
            return self::FAILURE;
        }

        if (User::where('email', $email)->exists()) {
            $this->error('An account with this email already exists.');
            return self::FAILURE;
        }

        $password = $this->secret('Administrator password (minimum 12 characters)');
        if (! is_string($password) || strlen($password) < 12 || $password !== $this->secret('Confirm password')) {
            $this->error('Passwords must match and be at least 12 characters.');
            return self::FAILURE;
        }

        $name = trim($this->argument('name'));
        if ($name === '') {
            $this->error('Administrator name cannot be empty.');
            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_admin' => true,
        ]);

        $this->info('Administrator created.');
        return self::SUCCESS;
    }
}
