<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatSession extends Model
{
    protected $fillable = [
        'channel',
        'external_chat_id',
        'external_user_id',
        'display_name',
        'default_repository_id',
        'last_command_at',
    ];

    protected function casts(): array
    {
        return [
            'last_command_at' => 'datetime',
        ];
    }

    public function defaultRepository(): BelongsTo
    {
        return $this->belongsTo(RepositoryConnection::class, 'default_repository_id');
    }

    public function commandLogs(): HasMany
    {
        return $this->hasMany(CommandLog::class);
    }
}
