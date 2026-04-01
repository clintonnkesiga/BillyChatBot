<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RepositoryConnection extends Model
{
    protected $fillable = [
        'provider',
        'owner',
        'name',
        'full_name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function chatSessions(): HasMany
    {
        return $this->hasMany(ChatSession::class, 'default_repository_id');
    }

    public function commandLogs(): HasMany
    {
        return $this->hasMany(CommandLog::class);
    }
}
