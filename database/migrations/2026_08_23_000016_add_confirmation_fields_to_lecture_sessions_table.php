<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lecture_sessions', function (Blueprint $table): void {
            $table->string('confirmation_mode')->nullable()->after('scheduled_at');
            $table->timestamp('reminder_sent_at')->nullable()->after('verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('lecture_sessions', function (Blueprint $table): void {
            $table->dropColumn(['confirmation_mode', 'reminder_sent_at']);
        });
    }
};