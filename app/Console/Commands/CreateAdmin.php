<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email} {--name=Admin} {--role=owner : owner atau operator}';

    protected $description = 'Membuat akun admin, atau menjadikan akun yang ada sebagai admin';

    public function handle(): int
    {
        $role = $this->option('role');

        if (! in_array($role, ['owner', 'operator'], true)) {
            $this->error('Peran harus owner atau operator.');

            return self::FAILURE;
        }

        $user = User::where('email', $this->argument('email'))->first();

        if ($user) {
            $user->update(['role' => $role]);
            $this->info("{$user->email} sekarang {$role}.");

            return self::SUCCESS;
        }

        $password = $this->secret('Kata sandi (minimal 8 karakter)');

        if (strlen((string) $password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');

            return self::FAILURE;
        }

        User::create(['email' => $this->argument('email'), 'name' => $this->option('name'), 'password' => $password, 'role' => $role]);
        $this->info('Akun admin dibuat.');

        return self::SUCCESS;
    }
}
