<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = (string) env('ADMIN_USER_NAME', 'Billy Admin');
        $email = (string) env('ADMIN_USER_EMAIL', 'techninjaug@gmail.com');
        $password = (string) env('ADMIN_USER_PASSWORD', 'Secret@123');

        if ($email === '' || $password === '') {
            throw new RuntimeException('Set ADMIN_USER_EMAIL and ADMIN_USER_PASSWORD before running AdminUserSeeder.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
            ],
        );
    }
}
