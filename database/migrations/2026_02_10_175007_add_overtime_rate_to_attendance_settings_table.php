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
        Schema::table('attendance_settings', function (Blueprint $table) {
            $table->bigInteger('overtime_rate_per_hour')->default(0)->after('penalty_per_hour');
            $table->time('overtime_min_duration')->nullable()->after('overtime_rate_per_hour'); // Minimal lembur dihitung (misal 1 jam)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_settings', function (Blueprint $table) {
            $table->dropColumn(['overtime_rate_per_hour', 'overtime_min_duration']);
        });
    }
};
