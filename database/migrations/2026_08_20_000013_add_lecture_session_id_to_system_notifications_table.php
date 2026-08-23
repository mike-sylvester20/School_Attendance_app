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
            $table->foreignId('lecture_session_id')
                ->nullable()
                ->after('announcement_id')
                ->constrained('lecture_sessions')
                ->nullOnDelete();
            $table->unique(['lecture_session_id', 'user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('system_notifications', function (Blueprint $table): void {
            $table->dropUnique('system_notifications_lecture_session_id_user_id_type_unique');
            $table->dropConstrainedForeignId('lecture_session_id');
        });
    }
};
