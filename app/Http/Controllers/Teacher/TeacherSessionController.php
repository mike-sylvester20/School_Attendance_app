<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Enums\ConfirmationMode;
use App\Enums\SessionStatus;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\LectureSession;
use Illuminate\View\View;

class TeacherSessionController extends Controller
{
    public function index(): View
    {
        $teacher = auth()->user()->teacher;
        $now = now();

        $needsConfirmation = LectureSession::query()
            ->where('teacher_id', $teacher->id)
            ->with(['subject.course'])
            ->where('verification_status', VerificationStatus::Pending)
            ->where('confirmation_mode', ConfirmationMode::Deferred)
            ->where('scheduled_at', '>', $now)
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $upcomingConfirmed = LectureSession::query()
            ->where('teacher_id', $teacher->id)
            ->with(['subject.course'])
            ->where('verification_status', VerificationStatus::Verified)
            ->where('scheduled_at', '>', $now)
            ->orderBy('scheduled_at', 'asc')
            ->get();

        $completed = LectureSession::query()
            ->where('teacher_id', $teacher->id)
            ->with(['subject.course'])
            ->where(function ($query) use ($now) {
                $query->where('session_status', SessionStatus::Completed)
                    ->orWhere('scheduled_at', '<=', $now);
            })
            ->orderByDesc('scheduled_at')
            ->get();

        $subjects = $teacher->subjects()->with('course')->orderBy('name')->get();

        return view('teacher.sessions.index', compact(
            'teacher',
            'subjects',
            'needsConfirmation',
            'upcomingConfirmed',
            'completed',
        ));
    }

    public function show(LectureSession $lectureSession): View
    {
        $this->authorize('view', $lectureSession);

        $lectureSession->load(['subject.course']);

        return view('teacher.sessions.show', compact('lectureSession'));
    }
}
