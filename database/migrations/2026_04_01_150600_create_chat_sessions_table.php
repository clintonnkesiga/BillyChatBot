<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('channel');
            $table->string('external_chat_id');
            $table->string('external_user_id')->nullable();
            $table->string('display_name')->nullable();
            $table->foreignId('default_repository_id')->nullable()->constrained('repository_connections')->nullOnDelete();
            $table->timestamp('last_command_at')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'external_chat_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_sessions');
    }
};
