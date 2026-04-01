<?php

namespace Tests\Feature;

use App\Models\IntegrationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IntegrationSettingsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function authenticated_users_can_view_the_settings_page(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $this->actingAs($user)
            ->get('/settings')
            ->assertOk()
            ->assertSee('Integration Settings');
    }

    #[Test]
    public function authenticated_users_can_store_github_settings(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $this->actingAs($user)->get('/settings');

        $this->actingAs($user)
            ->put('/settings', [
                '_token' => session()->token(),
                'section' => 'github',
                'github_app_id' => '123456',
                'github_app_private_key' => "-----BEGIN RSA PRIVATE KEY-----\nKEY\n-----END RSA PRIVATE KEY-----",
                'github_allowed_repositories' => 'acme/billing',
            ])
            ->assertRedirect('/settings');

        $settings = IntegrationSetting::query()->find(1);

        $this->assertNotNull($settings);
        $this->assertSame('123456', $settings->github_app_id);
        $this->assertSame('acme/billing', $settings->github_allowed_repositories);
        $this->assertNull($settings->telegram_bot_token);
        $this->assertNull($settings->whatsapp_token);
    }

    #[Test]
    public function authenticated_users_can_store_telegram_settings_independently(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $this->actingAs($user)->get('/settings');

        $this->actingAs($user)
            ->put('/settings', [
                '_token' => session()->token(),
                'section' => 'telegram',
                'telegram_bot_token' => 'telegram-token',
                'telegram_webhook_secret' => 'telegram-secret',
            ])
            ->assertRedirect('/settings');

        $settings = IntegrationSetting::query()->find(1);

        $this->assertNotNull($settings);
        $this->assertSame('telegram-token', $settings->telegram_bot_token);
        $this->assertSame('telegram-secret', $settings->telegram_webhook_secret);
    }

    #[Test]
    public function authenticated_users_can_store_whatsapp_settings_independently(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        $this->actingAs($user)->get('/settings');

        $this->actingAs($user)
            ->put('/settings', [
                '_token' => session()->token(),
                'section' => 'whatsapp',
                'whatsapp_token' => 'whatsapp-token',
                'whatsapp_phone_number_id' => '1234567890',
                'whatsapp_verify_token' => 'whatsapp-secret',
            ])
            ->assertRedirect('/settings');

        $settings = IntegrationSetting::query()->find(1);

        $this->assertNotNull($settings);
        $this->assertSame('whatsapp-token', $settings->whatsapp_token);
        $this->assertSame('1234567890', $settings->whatsapp_phone_number_id);
        $this->assertSame('whatsapp-secret', $settings->whatsapp_verify_token);
    }

    #[Test]
    public function blank_secret_fields_do_not_overwrite_existing_saved_secrets(): void
    {
        $user = User::query()->create([
            'name' => 'Billy Admin',
            'email' => 'admin@example.com',
            'password' => 'secret-password',
        ]);

        IntegrationSetting::current()->update([
            'telegram_bot_token' => 'existing-telegram-token',
            'telegram_webhook_secret' => 'existing-telegram-secret',
        ]);

        $this->actingAs($user)->get('/settings');

        $this->actingAs($user)
            ->put('/settings', [
                '_token' => session()->token(),
                'section' => 'telegram',
                'telegram_bot_token' => '',
                'telegram_webhook_secret' => '',
            ])
            ->assertRedirect('/settings');

        $settings = IntegrationSetting::query()->find(1);

        $this->assertNotNull($settings);
        $this->assertSame('existing-telegram-token', $settings->telegram_bot_token);
        $this->assertSame('existing-telegram-secret', $settings->telegram_webhook_secret);
    }
}
