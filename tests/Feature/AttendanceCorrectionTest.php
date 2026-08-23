<?php

declare(strict_types=1);

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function correctionContext(SessionStatus $sessionStatus = SessionStatus::Completed): array
{
    $faculty = Faculty::factory()->create();
    $course = Course::factory()->create(['faculty_id' => $faculty->id]);
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id, 'faculty_id' => $faculty->id]);
    $otherTeacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $otherTeacher = Teacher::factory()->create(['user_id' => $otherTeacherUser->id, 'faculty_id' => $faculty->id]);
    $student = Student::factory()->create(['course_id' => $course->id]);
    $subject = Subject::factory()->create(['course_id' => $course->id]);
    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => $sessionStatus,
    ]);
    $log = AttendanceLog::factory()->create([
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Absent,
    ]);
    $admin = User::factory()->admin()->create();

    return compact('teacherUser', 'teacher', 'otherTeacherUser', 'otherTeacher', 'student', 'subject', 'session', 'log', 'admin');
}

test('owning teacher can correct absent to present with an audit row', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    $correction = $log->correct($teacherUser, AttendanceStatus::Present->value, 'Verified attendance list');

    expect($log->fresh()->status)->toBe(AttendanceStatus::Present)
        ->and($correction->previous_status)->toBe(AttendanceStatus::Absent)
        ->and($correction->new_status)->toBe(AttendanceStatus::Present)
        ->and($correction->corrected_by_user_id)->toBe($teacherUser->id)
        ->and($correction->reason)->toBe('Verified attendance list');
    expect($log->corrections()->count())->toBe(1);
});

test('owning teacher can correct absent to excused only through correction', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    $log->correct($teacherUser, AttendanceStatus::Excused->value);

    expect($log->fresh()->status)->toBe(AttendanceStatus::Excused)
        ->and($log->corrections()->sole()->new_status)->toBe(AttendanceStatus::Excused);
});

test('non-owning teachers and students cannot correct attendance', function () {
    ['otherTeacherUser' => $otherTeacherUser, 'student' => $student, 'log' => $log] = correctionContext();

    expect(fn () => $log->correct($otherTeacherUser, AttendanceStatus::Present->value))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $log->correct($student->user, AttendanceStatus::Present->value))
        ->toThrow(AuthorizationException::class);
    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});

test('admin can correct a completed session they do not teach', function () {
    ['admin' => $admin, 'log' => $log] = correctionContext();

    $log->correct($admin, AttendanceStatus::Present->value);

    expect($log->fresh()->status)->toBe(AttendanceStatus::Present)
        ->and($log->corrections()->count())->toBe(1);
});

test('scheduled and active session logs cannot be corrected', function (SessionStatus $status) {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext($status);

    expect(fn () => $log->correct($teacherUser, AttendanceStatus::Present->value))
        ->toThrow(AuthorizationException::class);
    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
})->with([
    'scheduled' => SessionStatus::Scheduled,
    'active' => SessionStatus::ScanningActive,
]);

test('invalid correction status is rejected before mutation', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    expect(fn () => $log->correct($teacherUser, 'unknown'))
        ->toThrow(InvalidArgumentException::class);
    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});

test('multiple corrections preserve every audit row and latest status', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    $log->correct($teacherUser, AttendanceStatus::Present->value);
    $log->correct($teacherUser, AttendanceStatus::Excused->value, 'Approved exception');

    $corrections = $log->corrections()->orderBy('id')->get();
    expect($corrections)->toHaveCount(2)
        ->and($corrections[0]->previous_status)->toBe(AttendanceStatus::Absent)
        ->and($corrections[0]->new_status)->toBe(AttendanceStatus::Present)
        ->and($corrections[1]->previous_status)->toBe(AttendanceStatus::Present)
        ->and($corrections[1]->new_status)->toBe(AttendanceStatus::Excused)
        ->and($log->fresh()->status)->toBe(AttendanceStatus::Excused);
});

test('audit insertion failure rolls back the attendance status update', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();
    AttendanceCorrection::creating(fn (): never => throw new RuntimeException('audit unavailable'));

    try {
        expect(fn () => $log->correct($teacherUser, AttendanceStatus::Present->value))
            ->toThrow(RuntimeException::class, 'audit unavailable');
    } finally {
        AttendanceCorrection::flushEventListeners();
    }

    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});

test('corrections serialize final state and retain distinct audit rows', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    DB::transaction(function () use ($log, $teacherUser): void {
        $log->correct($teacherUser, AttendanceStatus::Present->value);
        $log->correct($teacherUser, AttendanceStatus::Absent->value);
    });

    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(2)
        ->and($log->corrections()->latest('id')->first()->new_status)->toBe(AttendanceStatus::Absent);
});

test('roster and QR paths never produce excused attendance', function () {
    ['teacherUser' => $teacherUser, 'subject' => $subject, 'session' => $session, 'student' => $student, 'log' => $log] = correctionContext(SessionStatus::ScanningActive);
    $log->delete();
    $subject->students()->attach($student);
    $session->freezeRoster();
    $result = AttendanceLog::recordForSession($teacherUser, $student, $session->fresh());

    expect($result['attendance']->status)->toBe(AttendanceStatus::Present)
        ->and(AttendanceLog::query()->where('status', AttendanceStatus::Excused)->count())->toBe(0);
    $session->update(['session_status' => SessionStatus::Completed]);
    $session->generateAbsences();
    expect(AttendanceLog::query()->where('status', AttendanceStatus::Excused)->count())->toBe(0);
});

test('owning teacher can correct attendance through the report route', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    $this->actingAs($teacherUser)
        ->post(route('teacher.attendance.correct', $log), [
            'new_status' => AttendanceStatus::Excused->value,
            'reason' => 'Approved medical absence',
        ])
        ->assertRedirect(route('teacher.sessions.attendance-report', $log->lectureSession));

    expect($log->fresh()->status)->toBe(AttendanceStatus::Excused)
        ->and($log->corrections()->sole()->reason)->toBe('Approved medical absence');
});

test('unauthorized teacher cannot correct attendance through the route', function () {
    ['otherTeacherUser' => $otherTeacherUser, 'log' => $log] = correctionContext();

    $this->actingAs($otherTeacherUser)
        ->post(route('teacher.attendance.correct', $log), [
            'new_status' => AttendanceStatus::Present->value,
        ])
        ->assertForbidden();

    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});

test('attendance correction route rejects non-completed sessions', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext(SessionStatus::ScanningActive);

    $this->actingAs($teacherUser)
        ->post(route('teacher.attendance.correct', $log), [
            'new_status' => AttendanceStatus::Present->value,
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('attendance');

    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});

test('admin can correct a completed session they do not teach through the admin route', function () {
    ['admin' => $admin, 'log' => $log] = correctionContext();

    $this->actingAs($admin)
        ->post(route('admin.attendance.correct', $log), [
            'new_status' => AttendanceStatus::Present->value,
            'reason' => 'Admin audit correction',
        ])
        ->assertRedirect(route('admin.attendance.index'));

    expect($log->fresh()->status)->toBe(AttendanceStatus::Present)
        ->and($log->corrections()->sole()->corrected_by_user_id)->toBe($admin->id);
});

test('admin correction route rejects non-completed sessions', function () {
    ['admin' => $admin, 'log' => $log] = correctionContext(SessionStatus::ScanningActive);

    $this->actingAs($admin)
        ->post(route('admin.attendance.correct', $log), [
            'new_status' => AttendanceStatus::Present->value,
        ])
        ->assertRedirect(route('admin.attendance.index'))
        ->assertSessionHasErrors('attendance');

    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});

test('non-admin users cannot use the admin correction route', function () {
    ['teacherUser' => $teacherUser, 'log' => $log] = correctionContext();

    $this->actingAs($teacherUser)
        ->post(route('admin.attendance.correct', $log), [
            'new_status' => AttendanceStatus::Present->value,
        ])
        ->assertForbidden();

    expect($log->fresh()->status)->toBe(AttendanceStatus::Absent)
        ->and($log->corrections()->count())->toBe(0);
});
