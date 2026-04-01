<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('github_app_id')->nullable();
            $table->text('github_app_private_key')->nullable();
            $table->text('github_allowed_repositories')->nullable();
            $table->text('telegram_bot_token')->nullable();
            $table->text('telegram_webhook_secret')->nullable();
            $table->text('whatsapp_token')->nullable();
            $table->string('whatsapp_phone_number_id')->nullable();
            $table->text('whatsapp_verify_token')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_settings');
    }
};
