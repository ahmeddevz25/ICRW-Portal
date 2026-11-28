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
        Schema::table('workshops', function (Blueprint $table) {
            $table->string('instructor_name')->nullable()->after('created_by');
            $table->string('instructor_title')->nullable()->after('instructor_name');
            $table->string('instructor_avatar')->nullable()->after('instructor_title');
            $table->string('zoom_link')->nullable()->after('venue_or_link');
            $table->string('zoom_passcode')->nullable()->after('zoom_link');
            $table->json('takeaways')->nullable()->after('outcomes');
            $table->string('seat_progress_percent')->default('70%')->after('total_seats');
        });

        Schema::table('workshop_registrations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('city')->nullable()->after('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('city');
        });

        Schema::table('workshop_registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });

        Schema::table('workshops', function (Blueprint $table) {
            $table->dropColumn([
                'instructor_name',
                'instructor_title',
                'instructor_avatar',
                'zoom_link',
                'zoom_passcode',
                'takeaways',
                'seat_progress_percent'
            ]);
        });
    }
};
