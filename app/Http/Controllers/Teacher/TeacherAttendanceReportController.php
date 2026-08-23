<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\LectureSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherAttendanceReportController extends Controller
{
    public function show(Request $request, LectureSession $lectureSession): View
    {
        $this->authorize('view', $lectureSession);

        $lectureSession->load([
            'subject.course',
            'attendanceLogs.student.user',
        ]);

        $status = AttendanceStatus::tryFrom($request->string('status')->toString());
        $attendanceLogs = $lectureSession->attendanceLogs
            ->when($status, fn ($logs) => $logs->where('status', $status))
            ->when($request->string('search')->isNotEmpty(), function ($logs) use ($request) {
                $search = strtolower($request->string('search')->toString());

                return $logs->filter(fn ($log) => str_contains(strtolower($log->student?->student_number ?? ''), $search)
                    || str_contains(strtolower(trim(($log->student?->user?->first_name ?? '').' '.($log->student?->user?->last_name ?? ''))), $search));
            })
            ->sortBy(fn ($attendanceLog) => $attendanceLog->student?->student_number)
            ->values();

        $counts = [
            'present' => $attendanceLogs->where('status', AttendanceStatus::Present)->count(),
            'absent' => $attendanceLogs->where('status', AttendanceStatus::Absent)->count(),
            'excused' => $attendanceLogs->where('status', AttendanceStatus::Excused)->count(),
            'total' => $attendanceLogs->count(),
        ];

        return view('teacher.attendance.report', [
            'lectureSession' => $lectureSession,
            'attendanceLogs' => $attendanceLogs,
            'counts' => $counts,
            'filters' => [
                'status' => $request->string('status')->toString(),
                'search' => $request->string('search')->toString(),
            ],
        ]);
    }
}
