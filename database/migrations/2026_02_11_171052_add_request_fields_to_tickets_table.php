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
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('type')->default('support')->after('ticket_id'); // support, task_request
            $table->foreignId('project_id')->nullable()->after('user_id')->constrained()->onDelete('set null');
            $table->json('request_data')->nullable()->after('description'); // For task details
            $table->foreignId('response_task_id')->nullable()->after('assigned_to')->constrained('tasks')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['project_id']);
            $table->dropForeign(['response_task_id']);
            $table->dropColumn(['type', 'project_id', 'request_data', 'response_task_id']);
        });
    }
};
