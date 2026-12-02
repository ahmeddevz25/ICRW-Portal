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
        if (!Schema::hasTable('site_visits')) {
            Schema::create('site_visits', function (Blueprint $table) {
                $table->id();
                $table->string('session_id', 100)->nullable()->index();
                $table->string('visitor_hash', 64)->index();
                $table->string('ip_address', 45)->nullable()->index();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('path', 255)->index();
                $table->string('page_title', 150)->nullable();
                $table->string('referrer', 500)->nullable();
                $table->string('referrer_source', 60)->default('Direct')->index();
                $table->string('device_type', 20)->default('Desktop')->index();
                $table->string('browser', 40)->nullable();
                $table->string('os', 40)->nullable();
                $table->text('user_agent')->nullable();
                $table->date('visited_date')->index();
                $table->timestamps();

                $table->index(['visited_date', 'visitor_hash']);
                $table->index(['created_at']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
