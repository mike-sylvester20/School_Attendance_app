<?php

use App\Enums\AttendanceStatus;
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
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createAttendanceHistoryStudent(string $firstName = 'History'): User
{
    $user = User::factory()->create([
        'first_name' => $firstName,
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);

    Student::factory()->create(['user_id' => $user->id, 'course_id' => 1]);

    return $user;
}

function createAttendanceHistoryRecord(User $studentUser, string $subjectName, string $subjectCode, string $scheduledAt, AttendanceStatus $status): AttendanceLog
{
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create([
        'course_id' => 1,
        'name' => $subjectName,
        'code' => $subjectCode,
    ]);
    $session = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'scheduled_at' => $scheduledAt,
    ]);

    return AttendanceLog::factory()->create([
        'student_id' => $studentUser->student->id,
        'lecture_session_id' => $session->id,
        'status' => $status,
        'scanned_at' => $scheduledAt,
    ]);
}

test('authenticated student can view their attendance history', function () {
    $student = createAttendanceHistoryStudent();
    createAttendanceHistoryRecord($student, 'Algorithms', 'CS201', '2026-08-19 09:00:00', AttendanceStatus::Present);

    $response = $this->actingAs($student)->get(route('student.attendance'));

    $response->assertOk()
        ->assertSee('Attendance History')
        ->assertSee('Algorithms')
        ->assertSee('CS201')
        ->assertSee('2026-08-19')
        ->assertSee('Present')
        ->assertSee('2026-08-19 09:00')
        ->assertDontSee('>Date<', false)
        ->assertDontSee('Back to Dashboard');
});

test('attendance history shows only the authenticated students records', function () {
    $student = createAttendanceHistoryStudent('Own');
    $otherStudent = createAttendanceHistoryStudent('Other');
    createAttendanceHistoryRecord($student, 'Own Subject', 'OWN101', '2026-08-19 09:00:00', AttendanceStatus::Present);
    createAttendanceHistoryRecord($otherStudent, 'Other Subject', 'OTH101', '2026-08-20 09:00:00', AttendanceStatus::Excused);

    $response = $this->actingAs($student)->get(route('student.attendance', [
        'student_id' => $otherStudent->student->id,
    ]));

    $response->assertOk()
        ->assertSee('Own Subject')
        ->assertDontSee('Other Subject')
        ->assertDontSee('OTH101');
});

test('attendance history is ordered newest session first', function () {
    $student = createAttendanceHistoryStudent();
    createAttendanceHistoryRecord($student, 'Older Subject', 'OLD101', '2026-08-10 09:00:00', AttendanceStatus::Present);
    createAttendanceHistoryRecord($student, 'Newer Subject', 'NEW101', '2026-08-20 09:00:00', AttendanceStatus::Absent);

    $response = $this->actingAs($student)->get(route('student.attendance'));

    $response->assertOk();
    expect($response->getContent())->toContain('Newer Subject')
        ->and(strpos($response->getContent(), 'Newer Subject'))->toBeLessThan(strpos($response->getContent(), 'Older Subject'));
});

test('empty attendance history displays an empty state', function () {
    $student = createAttendanceHistoryStudent();

    $this->actingAs($student)
        ->get(route('student.attendance'))
        ->assertOk()
        ->assertSee('No attendance records are available yet.');
});

test('unauthenticated users cannot view attendance history', function () {
    $this->get(route('student.attendance'))->assertRedirect('/login');
});

test('teachers cannot view student attendance history', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($teacher->user)
        ->get(route('student.attendance'))
        ->assertForbidden();
});

test('admins cannot view student attendance history', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($admin)
        ->get(route('student.attendance'))
        ->assertForbidden();
});

test('attendance history does not expose QR tokens or internal IDs', function () {
    $student = createAttendanceHistoryStudent();
    createAttendanceHistoryRecord($student, 'Secure Subject', 'SEC101', '2026-08-19 09:00:00', AttendanceStatus::Present);

    $response = $this->actingAs($student)->get(route('student.attendance'));

    $response->assertOk()
        ->assertDontSee($student->student->qr_code_token)
        ->assertDontSee('student_id')
        ->assertDontSee('lecture_session_id')
        ->assertDontSee('attendance_id');
});

test('attendance history is read only', function () {
    $student = createAttendanceHistoryStudent();
    $attendance = createAttendanceHistoryRecord($student, 'Read Only Subject', 'RO101', '2026-08-19 09:00:00', AttendanceStatus::Present);

    $response = $this->actingAs($student)->postJson(route('student.attendance'), [
        'attendance_id' => $attendance->id,
        'status' => AttendanceStatus::Absent->value,
    ]);

    $response->assertStatus(405);
    expect($attendance->fresh()->status)->toBe(AttendanceStatus::Present);
});
