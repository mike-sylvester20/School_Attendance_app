<?php

declare(strict_types=1);

use App\Enums\SessionStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecture_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete();
            $table->string('venue');
            $table->dateTime('scheduled_at');
            $table->string('verification_status')->default(VerificationStatus::Pending->value);
            $table->string('session_status')->default(SessionStatus::Scheduled->value);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('scanning_started_at')->nullable();
            $table->timestamp('scanning_ended_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecture_sessions');
    }
};
