<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Enums\SessionStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\LectureSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentSessionController extends Controller
{
    public function upcoming(Request $request): View
    {
        $student = $request->user()->student;

        abort_unless($student, 403, 'A student profile is required to view upcoming sessions.');

        $sessions = LectureSession::query()
            ->whereIn('subject_id', $student->subjects()->select('subjects.id'))
            ->where('scheduled_at', '>', now())
            ->where('session_status', '!=', SessionStatus::Cancelled->value)
            ->with('subject.course')
            ->orderBy('scheduled_at')
            ->get();

        return view('student.sessions.upcoming', [
            'sessions' => $sessions,
            'verificationStatus' => VerificationStatus::class,
        ]);
    }
}