<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_notifications', function (Blueprint $table): void {
            $table->foreignId('attendance_warning_subject_id')
                ->nullable()
                ->after('lecture_session_id')
                ->constrained('subjects')
                ->nullOnDelete();
            $table->unsignedInteger('attendance_warning_threshold')->nullable()->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('system_notifications', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('attendance_warning_subject_id');
            $table->dropColumn('attendance_warning_threshold');
        });
    }
};
