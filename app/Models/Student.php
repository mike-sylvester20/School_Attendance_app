<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'student_number',
        'course_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (Student $student): void {
            if (empty($student->qr_code_token)) {
                $token = Str::random(16);

                while (self::query()->where('qr_code_token', $token)->exists()) {
                    $token = Str::random(16);
                }

                $student->qr_code_token = $token;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(SubjectEnrollment::class);
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'subject_enrollments')
            ->using(SubjectEnrollment::class)
            ->withTimestamps();
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    /**
     * Resolve a Student from a QR code token.
     *
     * QR tokens are opaque, unique identifiers that map to a Student.
     * The token does NOT prove the physical identity of the person holding it.
     */
    public static function resolveFromQrToken(?string $token): ?self
    {
        $normalizedToken = trim((string) $token);

        if ($normalizedToken === '' || ! preg_match('/\A[A-Za-z0-9]{16}\z/', $normalizedToken)) {
            return null;
        }

        return static::query()->where('qr_code_token', $normalizedToken)->first();
    }
}
