<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('provider')->default('meta');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('credentials')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('webhook_verify_token')->nullable();
            $table->string('webhook_secret')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('provider');
            $table->index(['is_active', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_connections');
    }
};
