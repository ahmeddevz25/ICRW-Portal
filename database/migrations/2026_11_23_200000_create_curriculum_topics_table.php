<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('curriculum_topics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('workshop_categories')->cascadeOnDelete();
            $table->string('code')->nullable()->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('topic_type')->default('Masterclass');
            $table->text('lead_summary')->nullable();
            $table->longText('overview')->nullable();
            $table->string('schedule_label')->nullable();
            $table->string('duration_label')->default('2-Hour Live Interactive Masterclass');
            $table->string('seats_label')->default('Limited to 20 Seats');
            $table->string('cover_image')->nullable();
            $table->json('modules')->nullable();
            $table->json('outcomes')->nullable();
            $table->text('audience')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculum_topics');
    }
};
