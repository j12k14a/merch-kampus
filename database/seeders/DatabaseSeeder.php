<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Akun admin dan staf untuk praktikum (password di-hash otomatis oleh model User).
        User::unguarded(function () {
            User::updateOrCreate(
                ['email' => 'admin@merch.test'],
                ['name' => 'Admin Merch', 'password' => 'password', 'is_admin' => true],
            );

            User::updateOrCreate(
                ['email' => 'staf@merch.test'],
                ['name' => 'Staf Merch', 'password' => 'password', 'is_admin' => false],
            );
        });

        $this->call(ProductSeeder::class);
    }
}
