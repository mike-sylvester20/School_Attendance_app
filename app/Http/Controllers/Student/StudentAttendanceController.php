<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->student;

        abort_unless($student, 403, 'A student profile is required to access attendance history.');

        $attendanceLogs = $student->attendanceLogs()
            ->with('lectureSession.subject')
            ->get()
            ->sortByDesc(fn ($attendanceLog) => $attendanceLog->lectureSession?->scheduled_at)
            ->values();

        return view('student.attendance', [
            'attendanceLogs' => $attendanceLogs,
        ]);
    }
}
