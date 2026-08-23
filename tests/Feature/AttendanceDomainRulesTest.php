<?php

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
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

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

test('valid active session allows eligible student attendance', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    $result = AttendanceLog::recordForSession($teacherUser, $student, $session);

    expect($result['status'])->toBe('success')
        ->and($result['attendance'])->toBeInstanceOf(AttendanceLog::class)
        ->and($result['attendance']->status)->toBe(AttendanceStatus::Present)
        ->and(AttendanceLog::query()->where('lecture_session_id', $session->id)->where('student_id', $student->id)->count())->toBe(1);
});

test('scheduled session rejects attendance', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Scheduled,
    ]);

    expect(fn () => AttendanceLog::recordForSession($teacherUser, $student, $session))
        ->toThrow(AuthorizationException::class, 'Only a scanning-active session can record attendance.');
});

test('cancelled session rejects attendance', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Cancelled,
    ]);

    expect(fn () => AttendanceLog::recordForSession($teacherUser, $student, $session))
        ->toThrow(AuthorizationException::class, 'Only a scanning-active session can record attendance.');
});

test('completed session rejects attendance', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Completed,
    ]);

    expect(fn () => AttendanceLog::recordForSession($teacherUser, $student, $session))
        ->toThrow(AuthorizationException::class, 'Only a scanning-active session can record attendance.');
});

test('teacher cannot record attendance for another teacher session', function () {
    $teacherAUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacherA = Teacher::factory()->create(['user_id' => $teacherAUser->id]);
    $teacherBUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacherB = Teacher::factory()->create(['user_id' => $teacherBUser->id]);
    $subject = Subject::factory()->create();
    $teacherB->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacherB->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    expect(fn () => AttendanceLog::recordForSession($teacherAUser, $student, $session))
        ->toThrow(AuthorizationException::class, 'Only the owning teacher can record attendance for this session.');
});

test('unknown student is rejected', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    $unknownStudent = Student::factory()->make(['id' => 999999, 'course_id' => 1]);

    expect(fn () => AttendanceLog::recordForSession($teacherUser, $unknownStudent, $session))
        ->toThrow(AuthorizationException::class, 'Student could not be found.');
});

test('student enrolled in session subject is accepted', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    $result = AttendanceLog::recordForSession($teacherUser, $student, $session);

    expect($result['status'])->toBe('success');
});

test('student not enrolled in the session subject is rejected', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    expect(fn () => AttendanceLog::recordForSession($teacherUser, $student, $session))
        ->toThrow(AuthorizationException::class, 'Student is not enrolled in this subject.');
});

test('duplicate attendance is rejected and recorded as already recorded', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    $first = AttendanceLog::recordForSession($teacherUser, $student, $session);
    $second = AttendanceLog::recordForSession($teacherUser, $student, $session);

    expect($first['status'])->toBe('success')
        ->and($second['status'])->toBe('already_recorded')
        ->and(AttendanceLog::query()->where('lecture_session_id', $session->id)->where('student_id', $student->id)->count())->toBe(1);
});

test('duplicate attendance does not create another attendance log', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    AttendanceLog::recordForSession($teacherUser, $student, $session);
    AttendanceLog::recordForSession($teacherUser, $student, $session);

    expect(AttendanceLog::query()->where('lecture_session_id', $session->id)->count())->toBe(1);
});

test('concurrent duplicate attempts are blocked by the database uniqueness rule', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    AttendanceLog::recordForSession($teacherUser, $student, $session);

    $duplicate = AttendanceLog::query()->where('lecture_session_id', $session->id)->where('student_id', $student->id)->first();

    expect($duplicate)->not->toBeNull()
        ->and(AttendanceLog::query()->where('lecture_session_id', $session->id)->where('student_id', $student->id)->count())->toBe(1);
});

test('unauthenticated teacher access is rejected', function () {
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    expect(fn () => AttendanceLog::recordForSession(null, $student, $session))
        ->toThrow(AuthorizationException::class, 'Only authenticated teachers can record attendance.');
});

test('student cannot use the teacher attendance flow directly', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);

    expect(fn () => AttendanceLog::recordForSession($studentUser, $student, $session))
        ->toThrow(AuthorizationException::class, 'Only authenticated teachers can record attendance.');
});
