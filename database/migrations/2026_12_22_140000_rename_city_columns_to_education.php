<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workshop_registrations')
            && Schema::hasColumn('workshop_registrations', 'student_city')
            && !Schema::hasColumn('workshop_registrations', 'student_education')) {
            Schema::table('workshop_registrations', function (Blueprint $table) {
                $table->renameColumn('student_city', 'student_education');
            });
        }

        if (Schema::hasTable('users')
            && Schema::hasColumn('users', 'city')
            && !Schema::hasColumn('users', 'education')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('city', 'education');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workshop_registrations')
            && Schema::hasColumn('workshop_registrations', 'student_education')
            && !Schema::hasColumn('workshop_registrations', 'student_city')) {
            Schema::table('workshop_registrations', function (Blueprint $table) {
                $table->renameColumn('student_education', 'student_city');
            });
        }

        if (Schema::hasTable('users')
            && Schema::hasColumn('users', 'education')
            && !Schema::hasColumn('users', 'city')) {
            Schema::table('users', function (Blueprint $table) {
                $table->renameColumn('education', 'city');
            });
        }
    }
};
