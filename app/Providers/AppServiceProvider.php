<?php

namespace App\Providers;

use App\Models\IntegrationSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //test
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        try {
            if (! Schema::hasTable('integration_settings')) {
                return;
            }

            $settings = IntegrationSetting::query()->find(1);

            if (! $settings) {
                return;
            }

            config()->set('services.github.app_id', $settings->github_app_id ?: config('services.github.app_id'));
            config()->set('services.github.app.private_key', $settings->github_app_private_key ?: config('services.github.app.private_key'));
            config()->set('services.github.allowed_repositories', $settings->github_allowed_repositories ?: config('services.github.allowed_repositories'));
            config()->set('services.telegram.bot_token', $settings->telegram_bot_token ?: config('services.telegram.bot_token'));
            config()->set('services.telegram.webhook_secret', $settings->telegram_webhook_secret ?: config('services.telegram.webhook_secret'));
            config()->set('services.whatsapp.token', $settings->whatsapp_token ?: config('services.whatsapp.token'));
            config()->set('services.whatsapp.phone_number_id', $settings->whatsapp_phone_number_id ?: config('services.whatsapp.phone_number_id'));
            config()->set('services.whatsapp.verify_token', $settings->whatsapp_verify_token ?: config('services.whatsapp.verify_token'));
        } catch (\Throwable) {
            //
        }
    }
}
