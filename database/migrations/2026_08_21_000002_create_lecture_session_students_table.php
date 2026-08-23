<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecture_session_students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lecture_session_id')->constrained('lecture_sessions')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();

            $table->unique(['lecture_session_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecture_session_students');
    }
};
