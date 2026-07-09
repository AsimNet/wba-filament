<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Test mirror of the package's create_wba_reactions_table stub.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_reactions', function (Blueprint $table) {
            $table->id();
            $table->string('waba_message_id')->index();
            $table->string('phone')->index();
            $table->string('emoji');
            $table->enum('direction', ['incoming', 'outgoing'])->index();
            $table->string('reactor_name')->nullable();
            $table->string('reaction_waba_id')->nullable()->unique();
            $table->timestamp('reacted_at');
            $table->timestamps();

            $table->index(['waba_message_id', 'emoji']);
            $table->index(['phone', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_reactions');
    }
};
