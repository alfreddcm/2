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
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->integer('attendance_count')->default(0)->after('access_count');
            $table->integer('duration_minutes')->nullable()->after('attendance_count');
            $table->timestamp('last_activity_at')->nullable()->after('duration_minutes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance_sessions', function (Blueprint $table) {
            $table->dropColumn(['attendance_count', 'duration_minutes', 'last_activity_at']);
        });
    }
};
