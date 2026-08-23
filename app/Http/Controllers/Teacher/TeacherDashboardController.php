<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\LectureSession;
use Illuminate\View\View;

class TeacherDashboardController extends Controller
{
    /**
     * Display the teacher dashboard with profile and summary information.
     */
    public function dashboard(): View
    {
        $teacher = request()->user()->teacher;

        // Authorize teacher can view their own profile
        $this->authorize('view', $teacher);

        $assignedSubjects = $teacher->subjects()->orderBy('name')->get();
        $upcomingSessionCount = LectureSession::where('teacher_id', $teacher->id)
            ->where('scheduled_at', '>', now())
            ->count();
        $pendingVerificationCount = LectureSession::where('teacher_id', $teacher->id)
            ->where('verification_status', VerificationStatus::Pending)
            ->count();

        return view('teacher.dashboard', [
            'teacher' => $teacher,
            'assignedSubjects' => $assignedSubjects,
            'subjectCount' => $assignedSubjects->count(),
            'upcomingSessionCount' => $upcomingSessionCount,
            'pendingVerificationCount' => $pendingVerificationCount,
        ]);
    }

    /**
     * Display list of subjects assigned to the authenticated teacher.
     */
    public function subjects(): View
    {
        $teacher = request()->user()->teacher;

        // Get all subjects assigned to this teacher
        $subjects = $teacher->subjects()
            ->with('course.faculty')
            ->orderBy('name')
            ->get();

        return view('teacher.subjects.index', [
            'subjects' => $subjects,
            'teacher' => $teacher,
        ]);
    }
}
