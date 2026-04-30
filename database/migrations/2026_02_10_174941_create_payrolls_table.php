<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('month'); // Format: YYYY-MM
            $table->date('period_start'); // Start counting attendance/overtime
            $table->date('period_end');   // End counting

            // Earnings
            $table->bigInteger('basic_salary')->default(0);
            $table->bigInteger('total_allowance')->default(0);
            $table->bigInteger('total_overtime')->default(0);

            // Deductions
            $table->integer('late_times')->default(0); // Count of late days
            $table->bigInteger('late_amount')->default(0); // Total late penalty
            $table->integer('absent_days')->default(0); // Count of absent days
            $table->bigInteger('absent_amount')->default(0); // Total absent deduction

            $table->bigInteger('other_deductions')->default(0);

            // Calculation
            $table->bigInteger('gross_salary')->default(0); // basic + allowances + overtime
            $table->bigInteger('total_deduction')->default(0); // late + absent + other
            $table->bigInteger('net_salary')->default(0); // gross - deduction

            $table->string('status')->default('draft'); // draft, processed, paid
            $table->date('payment_date')->nullable();

            $table->timestamps();

            // Unique payroll per user per month
            $table->unique(['user_id', 'month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
