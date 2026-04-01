<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('repository_connections', function (Blueprint $table): void {
            $table->id();
            $table->string('provider')->default('github');
            $table->string('owner');
            $table->string('name');
            $table->string('full_name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repository_connections');
    }
};
