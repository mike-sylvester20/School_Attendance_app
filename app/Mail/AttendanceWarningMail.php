<?php

declare(strict_types=1);

namespace App\Mail;

use App\Models\Student;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

class AttendanceWarningMail extends Mailable implements ShouldQueue
{
    use SerializesModels;

    public Student $student;

    public string $subjectName;

    public int $absenceCount;

    public function __construct(Student $student, string $subjectName, int $absenceCount)
    {
        $this->student = $student;
        $this->subjectName = $subjectName;
        $this->absenceCount = $absenceCount;
    }

    public function build(): static
    {
        return $this->subject('Attendance warning for '.$this->subjectName)
            ->to($this->student->user->email)
            ->view('emails.attendance-warning', [
                'student' => $this->student,
                'subjectName' => $this->subjectName,
                'absenceCount' => $this->absenceCount,
            ]);
    }

    public function failed(Throwable $exception): void
    {
        Log::warning('attendance.warning.email_failed', [
            'student_id' => $this->student->getKey(),
            'subject_name' => $this->subjectName,
            'absence_count' => $this->absenceCount,
            'exception' => $exception,
        ]);
    }
}
