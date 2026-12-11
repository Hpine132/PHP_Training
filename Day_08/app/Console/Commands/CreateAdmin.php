<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create an active administrator account interactively';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Run this command in an interactive terminal.');

            return self::FAILURE;
        }

        $identity = [
            'name' => trim((string) $this->ask('Name')),
            'email' => strtolower(trim((string) $this->ask('Email'))),
        ];
        $validation = Validator::make($identity, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        ]);

        if ($validation->fails()) {
            foreach ($validation->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $password = (string) $this->secret('Password', false);
        if (mb_strlen($password) < 16 || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error('The password must be at least 16 characters, at most 72 bytes, and contain no NUL bytes.');

            return self::FAILURE;
        }

        if ($password !== $this->secret('Confirm password', false)) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $admin = User::query()->createOrFirst(['email' => $identity['email']], [
            'name' => $identity['name'],
            'password' => $password,
            'role' => UserRole::ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        if (! $admin->wasRecentlyCreated) {
            $this->error('An account already exists for that email.');

            return self::FAILURE;
        }

        $this->info('Administrator account created.');

        return self::SUCCESS;
    }
}
