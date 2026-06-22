<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_working_hours', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('default');
            $table->boolean('is_enabled')->default(true);
            $table->string('timezone')->default('Asia/Riyadh');
            $table->json('schedule')->nullable(); // {"sunday": {"enabled": true, "start": "08:00", "end": "17:00"}, ...}
            $table->boolean('send_out_of_hours_message')->default(false);
            $table->text('out_of_hours_message')->nullable();
            $table->boolean('skip_welcome_outside_hours')->default(true);
            $table->integer('welcome_menu_cooldown_hours')->default(4);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_working_hours');
    }
};
