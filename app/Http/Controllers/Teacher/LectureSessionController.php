<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Enums\SessionStatus;
use App\Enums\ConfirmationMode;
use App\Enums\VerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttendanceScanRequest;
use App\Http\Requests\StoreLectureSessionRequest;
use App\Models\AttendanceLog;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Services\SessionLifecycleNotifier;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Throwable;

class LectureSessionController extends Controller
{
    public function create(Subject $subject): View
    {
        $this->authorize('create', [LectureSession::class, $subject]);

        return view('teacher.sessions.create', compact('subject'));
    }

    public function store(StoreLectureSessionRequest $request, Subject $subject, SessionLifecycleNotifier $notifier): RedirectResponse
    {
        $this->authorize('create', [LectureSession::class, $subject]);

        $teacher = $request->user()->teacher;

        $session = LectureSession::create([
            'subject_id' => $subject->id,
            'teacher_id' => $teacher->id,
            'venue' => $request->validated('venue'),
            'scheduled_at' => $request->validated('scheduled_at'),
            'session_status' => SessionStatus::Scheduled,
            'confirmation_mode' => $request->validated('confirmation_mode'),
            'verification_status' => $request->validated('confirmation_mode') === ConfirmationMode::Immediate->value
                ? VerificationStatus::Verified
                : VerificationStatus::Pending,
            'verified_at' => $request->validated('confirmation_mode') === ConfirmationMode::Immediate->value ? now() : null,
        ]);
        $notifier->sessionScheduled($session);

        return redirect()->route('teacher.dashboard')->with('success', 'Lecture session created successfully.');
    }

    public function confirm(LectureSession $lectureSession, SessionLifecycleNotifier $notifier): RedirectResponse
    {
        $this->authorize('confirm', $lectureSession);

        abort_unless(
            $lectureSession->verification_status === VerificationStatus::Pending
                && $lectureSession->confirmation_mode === ConfirmationMode::Deferred,
            422,
            'Only a deferred pending session can be confirmed.',
        );

        $lectureSession->update([
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
        ]);
        $notifier->sessionConfirmed($lectureSession->fresh());

        return redirect()->route('teacher.sessions.show', $lectureSession)->with('success', 'Lecture session confirmed successfully.');
    }

    public function startScanning(LectureSession $lectureSession): RedirectResponse
    {
        $this->authorize('startScanning', $lectureSession);

        abort_unless($lectureSession->session_status === SessionStatus::Scheduled, 403, 'Only a scheduled session can be started.');

        $lectureSession->freezeRoster();
        $lectureSession->update([
            'session_status' => SessionStatus::ScanningActive,
            'scanning_started_at' => now(),
        ]);

        return redirect()->route('teacher.sessions.show', $lectureSession)->with('success', 'Lecture session started successfully.');
    }

    public function complete(LectureSession $lectureSession, SessionLifecycleNotifier $notifier): RedirectResponse
    {
        $this->authorize('stopScanning', $lectureSession);

        abort_unless($lectureSession->session_status === SessionStatus::ScanningActive, 403, 'Only an active session can be completed.');

        $lectureSession->generateAbsences();
        $lectureSession->update([
            'session_status' => SessionStatus::Completed,
            'scanning_ended_at' => now(),
        ]);

        $completedSession = $lectureSession->fresh();
        $notifier->sessionCompleted($completedSession);
        $notifier->sendAttendanceWarningsForSubject($completedSession);

        return redirect()->route('teacher.dashboard')->with('success', 'Lecture session completed successfully.');
    }

    public function cancel(LectureSession $lectureSession): RedirectResponse
    {
        $this->authorize('update', $lectureSession);

        abort_unless($lectureSession->session_status === SessionStatus::Scheduled, 403, 'Only a scheduled session can be cancelled.');

        $lectureSession->update([
            'session_status' => SessionStatus::Cancelled,
            'scanning_ended_at' => now(),
        ]);

        return redirect()->route('teacher.dashboard')->with('success', 'Lecture session cancelled successfully.');
    }

    public function processAttendance(StoreAttendanceScanRequest $request, LectureSession $lectureSession): JsonResponse|RedirectResponse
    {
        $teacher = $request->user();
        $rateLimitKey = 'attendance-scan:'.$teacher->id.':'.$lectureSession->id;

        if (RateLimiter::tooManyAttempts($rateLimitKey, 60)) {
            Log::warning('attendance.scan.rate_limited', [
                'user_id' => $teacher->id,
                'lecture_session_id' => $lectureSession->id,
            ]);

            return $this->attendanceResponse($request, $lectureSession, ['status' => 'rate_limited'], 429);
        }

        RateLimiter::hit($rateLimitKey, 60);

        if ($lectureSession->teacher_id !== $teacher->teacher->id) {
            Log::warning('attendance.scan.unauthorized_session', [
                'user_id' => $teacher->id,
                'lecture_session_id' => $lectureSession->id,
            ]);

            return $this->attendanceResponse($request, $lectureSession, ['status' => 'unauthorized_session'], 403);
        }

        if ($lectureSession->session_status !== SessionStatus::ScanningActive) {
            Log::notice('attendance.scan.session_not_active', [
                'user_id' => $teacher->id,
                'lecture_session_id' => $lectureSession->id,
            ]);

            return $this->attendanceResponse($request, $lectureSession, ['status' => 'session_not_active'], 422);
        }

        $student = null;

        try {
            $student = Student::resolveFromQrToken($request->validated('qr_payload'));

            if (! $student) {
                Log::notice('attendance.scan.invalid_qr', [
                    'user_id' => $teacher->id,
                    'lecture_session_id' => $lectureSession->id,
                ]);

                return $this->attendanceResponse($request, $lectureSession, ['status' => 'invalid_qr'], 422);
            }

            $result = AttendanceLog::recordForSession($teacher, $student, $lectureSession);
        } catch (AuthorizationException $exception) {
            $message = $exception->getMessage();

            if ($message === 'Student is not enrolled in this subject.') {
                Log::notice('attendance.scan.student_not_eligible', [
                    'user_id' => $teacher->id,
                    'lecture_session_id' => $lectureSession->id,
                    'student_id' => $student?->id,
                ]);
            }

            if ($message === 'Student account is inactive.') {
                Log::notice('attendance.scan.student_inactive', [
                    'user_id' => $teacher->id,
                    'lecture_session_id' => $lectureSession->id,
                    'student_id' => $student?->id,
                ]);
            }

            return $this->attendanceResponse($request, $lectureSession, [
                'status' => $this->attendanceStatusForException($exception),
            ], 422);
        } catch (Throwable $exception) {
            Log::error('attendance.scan.unexpected_error', [
                'user_id' => $teacher->id,
                'lecture_session_id' => $lectureSession->id,
                'exception' => $exception,
            ]);

            return $this->attendanceResponse($request, $lectureSession, ['status' => 'invalid_request'], 500);
        }

        if ($result['status'] === 'already_recorded') {
            Log::notice('attendance.scan.already_recorded', [
                'user_id' => $teacher->id,
                'lecture_session_id' => $lectureSession->id,
                'student_id' => $student->id,
            ]);

            return $this->attendanceResponse($request, $lectureSession, ['status' => 'already_recorded']);
        }

        return $this->attendanceResponse($request, $lectureSession, $result);
    }

    private function attendanceResponse(Request $request, LectureSession $lectureSession, array $payload, int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json($payload, $status);
        }

        $messages = [
            'success' => 'Attendance recorded successfully.',
            'already_recorded' => 'Attendance was already recorded for this session.',
            'invalid_qr' => 'This QR code is invalid or was not recognized.',
            'student_not_eligible' => 'This student is not enrolled in this session subject.',
            'student_inactive' => 'This student account is inactive and cannot scan in.',
            'session_not_active' => 'This session is no longer active. Scanning has stopped.',
            'unauthorized_session' => 'You are not authorized to scan this session.',
            'invalid_request' => 'The scan request was invalid. Please try again.',
            'rate_limited' => 'Too many scans. Please wait before scanning again.',
        ];

        $message = $messages[$payload['status'] ?? 'invalid_request'] ?? $messages['invalid_request'];

        return redirect()->route('teacher.sessions.show', $lectureSession)
            ->with('attendance_feedback', $message);
    }

    private function attendanceStatusForException(AuthorizationException $exception): string
    {
        return match ($exception->getMessage()) {
            'Only the owning teacher can record attendance for this session.' => 'unauthorized_session',
            'Only a scanning-active session can record attendance.' => 'session_not_active',
            'Student is not enrolled in this subject.' => 'student_not_eligible',
            'Student account is inactive.' => 'student_inactive',
            default => 'invalid_request',
        };
    }

    public function correctAttendance(Request $request, AttendanceLog $attendanceLog): RedirectResponse
    {
        $this->authorize('update', $attendanceLog);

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
            return redirect()
                ->route('teacher.sessions.attendance-report', $attendanceLog->lectureSession)
                ->withErrors(['attendance' => $exception->getMessage()]);
        } catch (\InvalidArgumentException $exception) {
            return redirect()
                ->route('teacher.sessions.attendance-report', $attendanceLog->lectureSession)
                ->withErrors(['attendance' => $exception->getMessage()]);
        }

        return redirect()
            ->route('teacher.sessions.attendance-report', $attendanceLog->lectureSession)
            ->with('success', 'Attendance corrected successfully.');
    }

    private function attendanceAuthorizationResponse(AuthorizationException $exception): JsonResponse
    {
        return match ($exception->getMessage()) {
            'Only the owning teacher can record attendance for this session.' => response()->json([
                'status' => 'unauthorized_session',
            ], 403),
            'Only a scanning-active session can record attendance.' => response()->json([
                'status' => 'session_not_active',
            ], 422),
            'Student is not enrolled in this subject.' => response()->json([
                'status' => 'student_not_eligible',
            ], 422),
            'Student account is inactive.' => response()->json([
                'status' => 'student_inactive',
            ], 422),
            default => response()->json(['status' => 'invalid_request'], 422),
        };
    }
}
