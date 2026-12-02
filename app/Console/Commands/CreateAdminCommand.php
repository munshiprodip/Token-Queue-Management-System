<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateAdminCommand extends Command
{
    protected $signature = 'tqms:create-admin
                            {--username= : Unique admin username}
                            {--name= : Full name of the administrator}
                            {--password= : Admin password (min 8 chars)}';

    protected $description = 'Provision an active ADMIN user account for KYAMCH TQMS';

    public function handle(): int
    {
        $username = $this->option('username') ?: $this->ask('Admin username');
        $name = $this->option('name') ?: $this->ask('Administrator full name', 'System Administrator');
        $password = $this->option('password') ?: $this->secret('Admin password (min 8 characters)');

        $username = Str::lower(trim((string) $username));

        $validator = Validator::make([
            'username' => $username,
            'name' => trim((string) $name),
            'password' => (string) $password,
        ], [
            'username' => ['required', 'string', 'max:64', 'regex:/^[a-z0-9._-]+$/', 'unique:users,username'],
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => trim((string) $name),
            'username' => $username,
            'password' => (string) $password,
            'role' => UserRole::ADMIN,
            'issuer_id' => null,
            'counter_id' => null,
            'is_active' => true,
        ]);

        $this->info("Admin user [{$user->username}] created successfully (ID: {$user->id}).");

        return self::SUCCESS;
    }
}
