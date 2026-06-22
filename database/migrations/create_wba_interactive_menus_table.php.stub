<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_interactive_menus', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('type')->default('buttons'); // buttons, list
            $table->text('body_text');
            $table->string('header_text')->nullable();
            $table->string('footer_text')->nullable();
            $table->string('button_text')->nullable();
            $table->boolean('is_welcome_menu')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index('is_welcome_menu');
            $table->index('is_active');
        });

        Schema::create('wba_menu_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('menu_id')->index();
            $table->string('item_id'); // Unique ID sent to WhatsApp (max 200 chars)
            $table->string('title'); // Button/item title (max 20-24 chars)
            $table->string('description')->nullable(); // List item description (max 72 chars)
            $table->string('action_type'); // text, url, whatsapp, callback
            $table->text('action_value')->nullable(); // URL, phone number, or text content
            $table->string('action_handler')->nullable(); // Callback handler class
            $table->json('action_payload')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['menu_id', 'sort_order']);
            $table->unique(['menu_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_menu_items');
        Schema::dropIfExists('wba_interactive_menus');
    }
};
