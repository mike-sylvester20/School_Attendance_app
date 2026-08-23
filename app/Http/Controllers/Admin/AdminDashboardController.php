<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $teacherSearch = trim($request->string('teacher_search')->toString());
        $teachers = Teacher::query()
            ->with(['user', 'faculty'])
            ->when($teacherSearch !== '', function ($query) use ($teacherSearch): void {
                $query->whereHas('user', function ($userQuery) use ($teacherSearch): void {
                    $userQuery->where(function ($nameQuery) use ($teacherSearch): void {
                        $nameQuery->where('first_name', 'like', '%'.$teacherSearch.'%')
                            ->orWhere('last_name', 'like', '%'.$teacherSearch.'%')
                            ->orWhere('email', 'like', '%'.$teacherSearch.'%');
                    });
                });
            })
            ->orderBy('staff_number')
            ->limit(10)
            ->get();

        $attendanceCounts = AttendanceLog::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $totalAttendance = (int) $attendanceCounts->sum();
        $presentAttendance = (int) ($attendanceCounts[AttendanceStatus::Present->value] ?? 0);

        return view('admin.dashboard', [
            'stats' => [
                'students' => Student::count(),
                'teachers' => Teacher::count(),
                'subjects' => Subject::count(),
                'activeSessions' => LectureSession::where('session_status', SessionStatus::ScanningActive)->count(),
                'attendanceTotal' => $totalAttendance,
                'attendancePresent' => $presentAttendance,
                'attendancePercentage' => $totalAttendance > 0 ? round(($presentAttendance / $totalAttendance) * 100, 1) : 0,
            ],
            'teachers' => $teachers,
            'teacherSearch' => $teacherSearch,
            'unreadNotificationCount' => $request->user()->receivedNotifications()->where('is_read', false)->count(),
        ]);
    }
}
