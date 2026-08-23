<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentProfileController extends Controller
{
    public function show(Request $request): View
    {
        $student = $request->user()->student;

        abort_unless($student, 403, 'A student profile is required to access this page.');

        $student->load(['user', 'course.faculty', 'subjects']);
        $attendanceLogs = $student->attendanceLogs()
            ->with('lectureSession.subject')
            ->get();
        $totalCount = $attendanceLogs->count();
        $statusCounts = [
            'present' => $attendanceLogs->where('status', AttendanceStatus::Present)->count(),
            'absent' => $attendanceLogs->where('status', AttendanceStatus::Absent)->count(),
            'excused' => $attendanceLogs->where('status', AttendanceStatus::Excused)->count(),
        ];
        $subjectAttendance = $attendanceLogs
            ->groupBy(fn ($attendanceLog) => $attendanceLog->lectureSession?->subject?->name ?? 'Unknown subject')
            ->map(function ($subjectLogs): array {
                $present = $subjectLogs->where('status', AttendanceStatus::Present)->count();
                $total = $subjectLogs->count();

                return [
                    'present' => $present,
                    'total' => $total,
                    'percentage' => $total > 0 ? round(($present / $total) * 100, 1) : 0,
                ];
            });

        return view('student.profile', [
            'student' => $student,
            'attendanceSummary' => [
                ...$statusCounts,
                'total' => $totalCount,
                'percentage' => $totalCount > 0 ? round(($statusCounts['present'] / $totalCount) * 100, 1) : 0,
            ],
            'subjectAttendance' => $subjectAttendance,
        ]);
    }
}
