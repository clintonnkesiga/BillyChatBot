<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_are_redirected_to_login_when_visiting_the_dashboard(): void
    {
        $this->get('/')
            ->assertRedirect('/login');
    }

    #[Test]
    public function users_can_log_in_and_view_the_dashboard(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $this->get('/login');

        $response = $this->post('/login', [
            '_token' => session()->token(),
            'email' => $user->email,
            'password' => 'secret-password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->get('/')->assertOk();
    }

    #[Test]
    public function users_can_log_out(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $this->get('/login');

        $this->actingAs($user)
            ->post('/logout', [
                '_token' => session()->token(),
            ])
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
