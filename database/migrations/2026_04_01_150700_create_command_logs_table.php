<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('command_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('chat_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('repository_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel');
            $table->string('action');
            $table->unsignedInteger('pull_request_number')->nullable();
            $table->string('status');
            $table->text('request_text');
            $table->json('response_payload')->nullable();
            $table->timestamp('executed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('command_logs');
    }
};
