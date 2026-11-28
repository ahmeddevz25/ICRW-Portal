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
        Schema::create('workshop_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('registration_code')->unique();
            $table->foreignId('workshop_id')->constrained('workshops')->cascadeOnDelete();
            $table->string('student_name');
            $table->string('student_email')->index();
            $table->string('student_phone');
            $table->string('student_city')->nullable();
            $table->string('payment_method')->default('bank_transfer'); // bank_transfer, easypaisa, jazzcash, manual
            $table->decimal('payment_amount', 10, 2)->default(0.00);
            $table->string('transaction_id')->nullable()->index();
            $table->string('payment_proof')->nullable();
            $table->string('payment_status')->default('pending')->index(); // pending, verified, rejected, refunded
            $table->string('enrollment_status')->default('registered')->index(); // registered, confirmed, attended, cancelled
            $table->timestamp('welcome_email_at')->nullable();
            $table->timestamp('confirmation_email_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workshop_registrations');
    }
};
