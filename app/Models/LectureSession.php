<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\ConfirmationMode;
use App\Enums\SessionStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class LectureSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_id',
        'teacher_id',
        'venue',
        'scheduled_at',
        'confirmation_mode',
        'verification_status',
        'session_status',
        'verified_at',
        'reminder_sent_at',
        'scanning_started_at',
        'scanning_ended_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'confirmation_mode' => ConfirmationMode::class,
            'verified_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
            'scanning_started_at' => 'datetime',
            'scanning_ended_at' => 'datetime',
            'verification_status' => VerificationStatus::class,
            'session_status' => SessionStatus::class,
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function rosterStudents(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'lecture_session_students');
    }

    public function freezeRoster(): int
    {
        return DB::transaction(function (): int {
            $session = static::query()->lockForUpdate()->findOrFail($this->id);

            if ($session->scanning_started_at !== null) {
                return 0;
            }

            $studentIds = $session->subject()->firstOrFail()->students()->pluck('students.id');
            $timestamp = now();
            $rows = $studentIds->map(fn (int $studentId): array => [
                'lecture_session_id' => $session->id,
                'student_id' => $studentId,
            ])->all();

            $inserted = $rows === [] ? 0 : DB::table('lecture_session_students')->insertOrIgnore($rows);
            $session->update(['scanning_started_at' => $timestamp]);
            $this->setRawAttributes($session->getAttributes());

            return $inserted;
        });
    }

    public function generateAbsences(): int
    {
        if ($this->session_status === SessionStatus::Cancelled) {
            return 0;
        }

        $rosterStudentIds = $this->rosterStudents()->pluck('students.id');
        $existingStudentIds = $this->attendanceLogs()->pluck('student_id');
        $missingStudentIds = $rosterStudentIds->diff($existingStudentIds);

        $timestamp = now();
        $rows = $missingStudentIds->map(fn (int $studentId): array => [
            'lecture_session_id' => $this->id,
            'student_id' => $studentId,
            'status' => AttendanceStatus::Absent->value,
            'scanned_at' => null,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ])->all();

        return $rows === [] ? 0 : DB::table('attendance_logs')->insertOrIgnore($rows);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(BroadcastAnnouncement::class);
    }
}
