<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if ((string) env('ADMIN_USER_EMAIL') !== '' && (string) env('ADMIN_USER_PASSWORD') !== '') {
            $this->call(AdminUserSeeder::class);
        }
    }
}
