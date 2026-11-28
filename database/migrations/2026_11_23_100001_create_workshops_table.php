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
        Schema::create('workshops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('workshop_categories')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code')->nullable()->index();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('workshop_type')->default('Masterclass');
            $table->text('lead_summary')->nullable();
            $table->longText('overview')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('schedule_time')->nullable();
            $table->string('duration')->default('2-Hour Live Interactive Masterclass');
            $table->decimal('fee', 10, 2)->default(0.00);
            $table->unsignedInteger('total_seats')->default(20);
            $table->string('venue_or_link')->default('Live Interactive Zoom Room');
            $table->json('modules')->nullable();
            $table->json('outcomes')->nullable();
            $table->text('audience')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->string('status')->default('upcoming')->index(); // upcoming, ongoing, completed, cancelled
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshops');
    }
};
