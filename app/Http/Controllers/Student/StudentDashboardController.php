<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function dashboard(Request $request): View
    {
        $student = $request->user()->student;

        abort_unless($student, 403, 'A student profile is required to access the student portal.');

        $student->load(['user', 'course.faculty']);
        $attendanceLogs = $student->attendanceLogs()
            ->with('lectureSession.subject')
            ->get()
            ->sortByDesc(fn ($attendanceLog) => $attendanceLog->lectureSession?->scheduled_at)
            ->values();
        $presentCount = $attendanceLogs->where('status', AttendanceStatus::Present)->count();
        $totalCount = $attendanceLogs->count();

        return view('student.dashboard', [
            'student' => $student,
            'recentAttendance' => $attendanceLogs->where('status', AttendanceStatus::Present)->take(2),
            'attendanceSummary' => [
                'attended' => $presentCount,
                'total' => $totalCount,
                'percentage' => $totalCount > 0 ? round(($presentCount / $totalCount) * 100, 1) : 0,
            ],
        ]);
    }
}
