<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([CatalogSeeder::class, PageSeeder::class]);

        // Akun admin untuk mencoba di lokal. Di server buat dengan: php artisan admin:create
        if (! app()->isProduction()) {
            User::updateOrCreate(['email' => 'admin@cetakpro.test'], [
                'name' => 'Admin CetakPro', 'password' => 'password', 'role' => 'owner',
            ]);
        }
    }
}
