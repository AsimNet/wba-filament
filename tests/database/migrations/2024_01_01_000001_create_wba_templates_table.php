<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wba_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('meta_template_name');
            $table->string('language', 10)->default('ar');
            $table->string('status')->default('PENDING');
            $table->string('category')->nullable();
            $table->string('parameter_format')->default('POSITIONAL');
            $table->json('components')->nullable();
            $table->json('parameters')->nullable();
            $table->json('example_data')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('synced_at')->nullable();
            $table->string('meta_template_id')->nullable()->index(); // Meta's template id, used for quality-score lookups
            $table->string('quality_score')->nullable(); // GREEN | YELLOW | RED | UNKNOWN
            $table->timestamp('quality_score_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['meta_template_name', 'language']);
            $table->index(['status', 'is_active']);
            $table->index('category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wba_templates');
    }
};
