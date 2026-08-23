<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminAttendanceFilterRequest;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Subject;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
    public function index(AdminAttendanceFilterRequest $request): View
    {
        abort_unless($request->user()?->role?->value === 'admin', 403);

        $filters = $request->validated();
        $attendanceQuery = AttendanceLog::query()
            ->with([
                'student.user',
                'lectureSession.subject.course.faculty',
                'lectureSession.teacher.user',
            ])
            ->when($filters['from'] ?? null, function ($query, string $from): void {
                $query->whereHas('lectureSession', function ($sessionQuery) use ($from): void {
                    $sessionQuery->whereDate('scheduled_at', '>=', $from);
                });
            })
            ->when($filters['to'] ?? null, function ($query, string $to): void {
                $query->whereHas('lectureSession', function ($sessionQuery) use ($to): void {
                    $sessionQuery->whereDate('scheduled_at', '<=', $to);
                });
            })
            ->when($filters['faculty_id'] ?? null, function ($query, int $facultyId): void {
                $query->whereHas('lectureSession.subject.course', function ($courseQuery) use ($facultyId): void {
                    $courseQuery->where('faculty_id', $facultyId);
                });
            })
            ->when($filters['course_id'] ?? null, function ($query, int $courseId): void {
                $query->whereHas('lectureSession.subject', function ($subjectQuery) use ($courseId): void {
                    $subjectQuery->where('course_id', $courseId);
                });
            })
            ->when($filters['subject_id'] ?? null, function ($query, int $subjectId): void {
                $query->whereHas('lectureSession', function ($sessionQuery) use ($subjectId): void {
                    $sessionQuery->where('subject_id', $subjectId);
                });
            });

        $statusCounts = (clone $attendanceQuery)
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $attendanceLogs = $attendanceQuery
            ->join('lecture_sessions', 'attendance_logs.lecture_session_id', '=', 'lecture_sessions.id')
            ->select('attendance_logs.*')
            ->orderByDesc('lecture_sessions.scheduled_at')
            ->orderByDesc('attendance_logs.scanned_at')
            ->orderByDesc('attendance_logs.id')
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'present' => (int) ($statusCounts[AttendanceStatus::Present->value] ?? 0),
            'absent' => (int) ($statusCounts[AttendanceStatus::Absent->value] ?? 0),
            'excused' => (int) ($statusCounts[AttendanceStatus::Excused->value] ?? 0),
            'total' => (int) $statusCounts->sum(),
        ];

        return view('admin.attendance.index', [
            'attendanceLogs' => $attendanceLogs,
            'counts' => $counts,
            'faculties' => Faculty::query()->orderBy('name')->get(),
            'courses' => Course::query()->orderBy('name')->get(),
            'subjects' => Subject::query()->orderBy('name')->get(),
            'filters' => $filters,
        ]);
    }

    public function correct(Request $request, AttendanceLog $attendanceLog): RedirectResponse
    {
        $validated = $request->validate([
            'new_status' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $attendanceLog->correct(
                $request->user(),
                $validated['new_status'],
                $validated['reason'] ?? null,
            );
        } catch (AuthorizationException $exception) {
            return redirect()->route('admin.attendance.index')
                ->withErrors(['attendance' => $exception->getMessage()]);
        } catch (\InvalidArgumentException $exception) {
            return redirect()->route('admin.attendance.index')
                ->withErrors(['attendance' => $exception->getMessage()]);
        }

        return redirect()->route('admin.attendance.index')
            ->with('success', 'Attendance corrected successfully.');
    }
}
