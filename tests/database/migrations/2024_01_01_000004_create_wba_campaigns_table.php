<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('connection_id')->nullable()->index();
            $table->unsignedBigInteger('template_id')->nullable()->index();
            $table->timestamp('scheduled_at')->nullable();
            $table->json('status_counts')->nullable();
            $table->json('filters_snapshot')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_campaigns');
    }
};
