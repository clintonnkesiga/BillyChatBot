<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommandLog extends Model
{
    protected $fillable = [
        'chat_session_id',
        'repository_connection_id',
        'channel',
        'action',
        'pull_request_number',
        'status',
        'request_text',
        'response_payload',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'response_payload' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function chatSession(): BelongsTo
    {
        return $this->belongsTo(ChatSession::class);
    }

    public function repositoryConnection(): BelongsTo
    {
        return $this->belongsTo(RepositoryConnection::class);
    }
}
