<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('waba_message_id')->nullable()->unique();
            $table->unsignedBigInteger('connection_id')->nullable()->index();
            $table->string('phone')->index();
            $table->string('contact_name')->nullable();
            $table->enum('direction', ['incoming', 'outgoing'])->index();
            $table->string('type')->default('text'); // text, image, button, interactive, document, audio, video, sticker, location, contacts
            $table->text('body')->nullable();
            $table->json('metadata')->nullable(); // media urls, button data, etc.
            $table->string('status')->default('received'); // received, sent, delivered, read, failed
            $table->text('error_message')->nullable();
            $table->timestamp('message_timestamp')->nullable(); // Original message timestamp from Meta
            $table->timestamp('read_at')->nullable(); // When the message was read by the admin
            $table->timestamps();

            $table->index(['phone', 'created_at']);
            $table->index(['direction', 'created_at']);
            $table->index(['direction', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_conversations');
    }
};
