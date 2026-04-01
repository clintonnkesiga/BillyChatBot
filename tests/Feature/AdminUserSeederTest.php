<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_creates_the_admin_user_from_environment_values(): void
    {
        putenv('ADMIN_USER_NAME=Billy Admin');
        putenv('ADMIN_USER_EMAIL=admin@example.com');
        putenv('ADMIN_USER_PASSWORD=secret-password');

        $this->seed(AdminUserSeeder::class);

        $user = User::query()->where('email', 'admin@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('Billy Admin', $user->name);
        $this->assertTrue(password_verify('secret-password', (string) $user->password));
    }
}
