<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class AttendanceLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'lecture_session_id',
        'student_id',
        'status',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'scanned_at' => 'datetime',
        ];
    }

    public static function recordForSession(?User $teacher, Student $student, LectureSession $session): array
    {
        if (! $teacher || $teacher->role !== UserRole::Teacher || ! $teacher->teacher) {
            throw new AuthorizationException('Only authenticated teachers can record attendance.');
        }

        if ($session->teacher_id !== $teacher->teacher->id) {
            throw new AuthorizationException('Only the owning teacher can record attendance for this session.');
        }

        if ($session->session_status !== SessionStatus::ScanningActive) {
            throw new AuthorizationException('Only a scanning-active session can record attendance.');
        }

        if (! $student->exists) {
            throw new AuthorizationException('Student could not be found.');
        }

        if ($student->user?->status !== UserStatus::Active) {
            throw new AuthorizationException('Student account is inactive.');
        }

        $subject = $session->subject()->first();
        if (! $subject) {
            throw new AuthorizationException('Session subject could not be found.');
        }

        $hasRoster = $session->scanning_started_at !== null || $session->rosterStudents()->exists();
        $isEligible = $hasRoster
            ? $session->rosterStudents()->whereKey($student->id)->exists()
            : $student->subjects()->where('subjects.id', $subject->id)->exists();
        if (! $isEligible) {
            throw new AuthorizationException('Student is not enrolled in this subject.');
        }

        $existing = static::query()
            ->where('lecture_session_id', $session->id)
            ->where('student_id', $student->id)
            ->first();

        if ($existing) {
            return [
                'status' => 'already_recorded',
                'attendance' => $existing,
            ];
        }

        try {
            return DB::transaction(function () use ($session, $student) {
                $existingAgain = static::query()
                    ->where('lecture_session_id', $session->id)
                    ->where('student_id', $student->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingAgain) {
                    return [
                        'status' => 'already_recorded',
                        'attendance' => $existingAgain,
                    ];
                }

                $attendance = static::query()->create([
                    'lecture_session_id' => $session->id,
                    'student_id' => $student->id,
                    'status' => AttendanceStatus::Present,
                    'scanned_at' => now(),
                ]);

                return [
                    'status' => 'success',
                    'attendance' => $attendance,
                ];
            });
        } catch (QueryException $exception) {
            $isDuplicateConstraint = str_contains($exception->getMessage(), 'attendance_logs_lecture_session_id_student_id_unique');

            if ($isDuplicateConstraint) {
                $existing = static::query()
                    ->where('lecture_session_id', $session->id)
                    ->where('student_id', $student->id)
                    ->first();

                return [
                    'status' => 'already_recorded',
                    'attendance' => $existing,
                ];
            }

            throw $exception;
        }
    }

    public function lectureSession(): BelongsTo
    {
        return $this->belongsTo(LectureSession::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class);
    }

    public function correct(User $actor, string $newStatus, ?string $reason = null): AttendanceCorrection
    {
        $status = AttendanceStatus::tryFrom($newStatus);

        if (! $status) {
            throw new \InvalidArgumentException('Attendance status must be Present, Absent, or Excused.');
        }

        return DB::transaction(function () use ($actor, $status, $reason): AttendanceCorrection {
            $attendanceLog = static::query()
                ->with('lectureSession.teacher')
                ->lockForUpdate()
                ->findOrFail($this->id);

            if ($attendanceLog->lectureSession?->session_status !== SessionStatus::Completed) {
                throw new AuthorizationException('Only completed session attendance can be corrected.');
            }

            $isAdmin = $actor->role === UserRole::Admin;
            $ownsSession = $actor->role === UserRole::Teacher
                && $actor->teacher?->id === $attendanceLog->lectureSession?->teacher_id;

            if (! $isAdmin && ! $ownsSession) {
                throw new AuthorizationException('You are not authorized to correct this attendance log.');
            }

            $previousStatus = $attendanceLog->status;
            $attendanceLog->update(['status' => $status]);

            return $attendanceLog->corrections()->create([
                'corrected_by_user_id' => $actor->id,
                'previous_status' => $previousStatus,
                'new_status' => $status,
                'reason' => $reason,
            ]);
        });
    }
}
