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
        Schema::create('attendance_settings', function (Blueprint $table) {
            $table->id();
            $table->string('latitude')->nullable();
            $table->string('longitude')->nullable();
            $table->integer('radius')->default(100); // in meters
            $table->time('late_start_time')->default('08:00:00');
            $table->decimal('penalty_per_hour', 10, 2)->default(0);
            $table->string('penalty_cutoff_type')->default('time'); // 'time' or 'minutes'
            $table->string('penalty_cutoff_value')->default('09:00:00'); // could be time or minutes
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendance_settings');
    }
};
