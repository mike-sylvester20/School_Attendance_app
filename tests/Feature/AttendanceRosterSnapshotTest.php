<?php

declare(strict_types=1);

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
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function rosterContext(): array
{
    $faculty = Faculty::factory()->create();
    $course = Course::factory()->create(['faculty_id' => $faculty->id]);
    $teacher = Teacher::factory()->create(['faculty_id' => $faculty->id]);
    $subject = Subject::factory()->create(['course_id' => $course->id]);
    $teacher->subjects()->attach($subject);
    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Scheduled,
    ]);

    return [$teacher, $subject, $session, $course];
}

function rosterStudent(Course $course, string $email): Student
{
    $user = User::factory()->create([
        'email' => $email,
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);

    return Student::factory()->create(['user_id' => $user->id, 'course_id' => $course->id]);
}

test('roster freezes enrollment at session start and excludes later enrollees', function () {
    [, $subject, $session, $course] = rosterContext();
    $beforeStart = rosterStudent($course, 'before@example.com');
    $afterStart = rosterStudent($course, 'after@example.com');
    $subject->students()->attach($beforeStart);

    expect($session->freezeRoster())->toBe(1);

    $subject->students()->attach($afterStart);
    $session->refresh();

    expect($session->freezeRoster())->toBe(0);
    expect($session->rosterStudents()->pluck('students.id')->all())->toBe([$beforeStart->id]);
    expect($session->generateAbsences())->toBe(1);
    $this->assertDatabaseHas('attendance_logs', [
        'lecture_session_id' => $session->id,
        'student_id' => $beforeStart->id,
        'status' => AttendanceStatus::Absent->value,
    ]);
    $this->assertDatabaseMissing('attendance_logs', [
        'lecture_session_id' => $session->id,
        'student_id' => $afterStart->id,
    ]);
});

test('session lifecycle freezes the roster at start and generates absences at completion', function () {
    [$teacher, $subject, $session, $course] = rosterContext();
    $student = rosterStudent($course, 'lifecycle@example.com');
    $subject->students()->attach($student);

    $this->actingAs($teacher->user)
        ->post(route('teacher.sessions.start-scanning', $session))
        ->assertRedirect(route('teacher.sessions.show', $session));
    expect($session->fresh()->rosterStudents()->whereKey($student->id)->exists())->toBeTrue();

    $this->actingAs($teacher->user)
        ->post(route('teacher.sessions.complete', $session))
        ->assertRedirect(route('teacher.dashboard'));
    $this->assertDatabaseHas('attendance_logs', [
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Absent->value,
    ]);
});

test('a started session with an empty roster cannot later admit an enrollee', function () {
    [$teacher, $subject, $session, $course] = rosterContext();
    $this->actingAs($teacher->user)->post(route('teacher.sessions.start-scanning', $session));
    $student = rosterStudent($course, 'late-empty@example.com');
    $subject->students()->attach($student);

    expect(fn () => AttendanceLog::recordForSession($teacher->user, $student, $session->fresh()))
        ->toThrow(AuthorizationException::class);
});

test('scanning a rostered student records present and completion preserves it', function () {
    [$teacher, $subject, $session, $course] = rosterContext();
    $student = rosterStudent($course, 'present@example.com');
    $subject->students()->attach($student);
    $session->freezeRoster();
    $session->update(['session_status' => SessionStatus::ScanningActive]);

    $result = AttendanceLog::recordForSession($teacher->user, $student, $session);

    expect($result['status'])->toBe('success')
        ->and($session->generateAbsences())->toBe(0);
    expect($student->attendanceLogs()->where('lecture_session_id', $session->id)->sole()->status)
        ->toBe(AttendanceStatus::Present);
});

test('unenrollment does not alter historical roster or attendance', function () {
    [, $subject, $session, $course] = rosterContext();
    $student = rosterStudent($course, 'history@example.com');
    $subject->students()->attach($student);
    $session->freezeRoster();
    $session->generateAbsences();
    $subject->students()->detach($student);

    expect($session->rosterStudents()->whereKey($student->id)->exists())->toBeTrue();
    $this->assertDatabaseHas('attendance_logs', [
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Absent->value,
    ]);
});

test('cancelled sessions do not generate absences', function () {
    [, $subject, $session, $course] = rosterContext();
    $student = rosterStudent($course, 'cancelled@example.com');
    $subject->students()->attach($student);
    $session->freezeRoster();
    $session->update(['session_status' => SessionStatus::Cancelled]);

    expect($session->generateAbsences())->toBe(0);
    $this->assertDatabaseMissing('attendance_logs', ['lecture_session_id' => $session->id]);
});

test('duplicate roster and attendance rows remain database protected', function () {
    [, $subject, $session, $course] = rosterContext();
    $student = rosterStudent($course, 'duplicate@example.com');
    $subject->students()->attach($student);
    $session->freezeRoster();

    expect(fn () => $session->rosterStudents()->attach($student->id))
        ->toThrow(QueryException::class);

    AttendanceLog::create([
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present,
    ]);
    expect(fn () => AttendanceLog::create([
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present,
    ]))->toThrow(QueryException::class);
});

test('factory defaults create independent related records without ID assumptions', function () {
    Faculty::factory()->create();
    Course::factory()->create();
    User::factory()->create();

    $session = LectureSession::factory()->create();
    $attendance = AttendanceLog::factory()->create();
    $notification = SystemNotification::factory()->create();

    expect($session->subject)->not->toBeNull()
        ->and($session->teacher)->not->toBeNull()
        ->and($attendance->lectureSession)->not->toBeNull()
        ->and($attendance->student)->not->toBeNull()
        ->and($notification->user)->not->toBeNull();
});

test('post-start enrollee is excluded from attendance percentage denominator', function () {
    [, $subject, $session, $course] = rosterContext();
    $rostered = rosterStudent($course, 'rostered@example.com');
    $late = rosterStudent($course, 'late@example.com');
    $subject->students()->attach($rostered);
    $session->freezeRoster();
    $subject->students()->attach($late);
    $session->generateAbsences();

    $logs = AttendanceLog::where('lecture_session_id', $session->id)->get();
    expect($logs)->toHaveCount(1)
        ->and($logs->where('status', AttendanceStatus::Present)->count())->toBe(0)
        ->and($logs->where('status', AttendanceStatus::Absent)->count())->toBe(1);
});
