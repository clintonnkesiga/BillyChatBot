<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationSetting extends Model
{
    protected $fillable = [
        'github_app_id',
        'github_app_private_key',
        'github_allowed_repositories',
        'telegram_bot_token',
        'telegram_webhook_secret',
        'whatsapp_token',
        'whatsapp_phone_number_id',
        'whatsapp_verify_token',
    ];

    protected function casts(): array
    {
        return [
            'github_app_private_key' => 'encrypted',
            'telegram_bot_token' => 'encrypted',
            'telegram_webhook_secret' => 'encrypted',
            'whatsapp_token' => 'encrypted',
            'whatsapp_verify_token' => 'encrypted',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }
}
