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
        if (!Schema::hasColumn('users', 'temp_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('temp_password', 100)->nullable()->after('password');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'temp_password')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('temp_password');
            });
        }
    }
};
