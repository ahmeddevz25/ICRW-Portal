<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workshops') && !Schema::hasColumn('workshops', 'scheduled_at')) {
            Schema::table('workshops', function (Blueprint $table) {
                $table->dateTime('scheduled_at')->nullable()->after('schedule_time')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('workshops') && Schema::hasColumn('workshops', 'scheduled_at')) {
            Schema::table('workshops', function (Blueprint $table) {
                $table->dropIndex(['scheduled_at']);
                $table->dropColumn('scheduled_at');
            });
        }
    }
};
