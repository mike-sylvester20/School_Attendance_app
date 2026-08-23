<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('lecture_sessions')
            ->whereNull('confirmation_mode')
            ->where('verification_status', 'verified')
            ->update(['confirmation_mode' => 'immediate']);

        DB::table('lecture_sessions')
            ->whereNull('confirmation_mode')
            ->where('verification_status', 'pending')
            ->update(['confirmation_mode' => 'deferred']);

        Schema::table('lecture_sessions', function (Blueprint $table): void {
            $table->string('confirmation_mode')->default('immediate')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('lecture_sessions', function (Blueprint $table): void {
            $table->string('confirmation_mode')->nullable()->default(null)->change();
        });
    }
};