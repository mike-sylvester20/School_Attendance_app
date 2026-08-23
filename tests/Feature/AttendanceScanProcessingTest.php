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
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createAttendanceScanContext(SessionStatus $status = SessionStatus::ScanningActive): array
{
    $teacherUser = User::factory()->create([
        'role' => UserRole::Teacher,
        'status' => UserStatus::Active,
    ]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id, 'faculty_id' => 1]);
    $subject = Subject::factory()->create(['course_id' => 1]);
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create([
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => $status,
    ]);

    return [$teacherUser, $teacher, $student, $session];
}

test('unauthenticated request is rejected', function () {
    [, , $student, $session] = createAttendanceScanContext();

    $response = $this->postJson(route('teacher.sessions.attendance.store', $session), [
        'qr_payload' => $student->qr_code_token,
    ]);

    $response->assertUnauthorized();
});

test('teacher can record attendance for an eligible student in their active session', function () {
    [$teacherUser, $teacher, $student, $session] = createAttendanceScanContext();

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertOk()->assertJson([
        'status' => 'success',
        'attendance' => [
            'lecture_session_id' => $session->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Present->value,
        ],
    ]);

    $this->assertDatabaseHas('attendance_logs', [
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present->value,
    ]);

    expect(AttendanceLog::query()->where('lecture_session_id', $session->id)->count())->toBe(1);
    expect($response->json('attendance.scanned_at'))->not->toBeNull();
});

test('teacher can record attendance from the manual QR token entry path', function () {
    [$teacherUser, , $student, $session] = createAttendanceScanContext();

    $response = $this->actingAs($teacherUser)->post(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token],
    );

    $response->assertRedirect(route('teacher.sessions.show', $session))
        ->assertSessionHas('attendance_feedback', 'Attendance recorded successfully.');
    $this->assertDatabaseHas('attendance_logs', [
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present->value,
    ]);
});

test('manual QR token entry rejects an invalid token like camera scanning', function () {
    [$teacherUser, , , $session] = createAttendanceScanContext();

    $this->actingAs($teacherUser)
        ->post(route('teacher.sessions.attendance.store', $session), ['qr_payload' => 'invalid-token'])
        ->assertRedirect(route('teacher.sessions.show', $session))
        ->assertSessionHas('attendance_feedback', 'This QR code is invalid or was not recognized.');
});

test('teacher cannot record attendance for another teachers session', function () {
    [$teacherUser, , $student, $session] = createAttendanceScanContext();
    $otherTeacherUser = User::factory()->create([
        'role' => UserRole::Teacher,
        'status' => UserStatus::Active,
    ]);
    Teacher::factory()->create(['user_id' => $otherTeacherUser->id, 'faculty_id' => 1]);

    $response = $this->actingAs($otherTeacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertForbidden();
    expect(AttendanceLog::query()->count())->toBe(0);
});

test('student cannot use the teacher attendance endpoint', function () {
    [, , $student, $session] = createAttendanceScanContext();

    $response = $this->actingAs($student->user)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertForbidden();
    expect(AttendanceLog::query()->count())->toBe(0);
});

it('rejects scheduled, cancelled, and completed sessions', function (SessionStatus $status) {
    [$teacherUser, , $student, $session] = createAttendanceScanContext($status);

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertStatus(422)->assertJson(['status' => 'session_not_active']);
    expect(AttendanceLog::query()->count())->toBe(0);
})->with([
    'scheduled' => SessionStatus::Scheduled,
    'cancelled' => SessionStatus::Cancelled,
    'completed' => SessionStatus::Completed,
]);

test('unknown, malformed, and empty QR payloads return generic invalid QR results', function (string $payload) {
    [$teacherUser, , , $session] = createAttendanceScanContext();

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $payload]
    );

    $response->assertStatus(422)->assertJson(['status' => 'invalid_qr']);
    expect($response->json())->not->toHaveKey('qr_payload');
    expect(AttendanceLog::query()->count())->toBe(0);
})->with([
    'unknown' => 'randomtoken123abc',
    'malformed' => 'invalid!@#$token123',
    'empty' => '',
]);

test('missing QR payload is rejected as invalid request', function () {
    [$teacherUser, , , $session] = createAttendanceScanContext();

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        []
    );

    $response->assertStatus(422)->assertJson(['status' => 'invalid_request']);
});

test('non-string QR payload is rejected as invalid request', function () {
    [$teacherUser, , , $session] = createAttendanceScanContext();

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => ['token']]
    );

    $response->assertStatus(422)->assertJson(['status' => 'invalid_request']);
});

test('client identity and attendance fields cannot override server values', function () {
    [$teacherUser, , $student, $session] = createAttendanceScanContext();
    $otherStudent = Student::factory()->create(['course_id' => 1]);

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        [
            'qr_payload' => $student->qr_code_token,
            'student_id' => $otherStudent->id,
            'teacher_id' => 999999,
            'subject_id' => 999999,
            'attendance_status' => AttendanceStatus::Absent->value,
        ]
    );

    $response->assertOk()->assertJsonPath('attendance.student_id', $student->id);
    $response->assertJsonPath('attendance.status', AttendanceStatus::Present->value);
    expect(AttendanceLog::query()->where('student_id', $otherStudent->id)->count())->toBe(0);
});

test('non-enrolled student is rejected', function () {
    [$teacherUser, , , $session] = createAttendanceScanContext();
    $otherStudentUser = User::factory()->create([
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);
    $otherStudent = Student::factory()->create(['user_id' => $otherStudentUser->id, 'course_id' => 1]);

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $otherStudent->qr_code_token]
    );

    $response->assertStatus(422)->assertJson(['status' => 'student_not_eligible']);
    expect(AttendanceLog::query()->count())->toBe(0);
});

test('inactive student account is rejected with a distinct student_inactive result', function () {
    [$teacherUser, $teacher, $student, $session] = createAttendanceScanContext();
    $student->user->update(['status' => UserStatus::Inactive]);

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertStatus(422)->assertJson(['status' => 'student_inactive']);
    expect(AttendanceLog::query()->count())->toBe(0);
});

test('repeated scan returns already recorded without creating another row', function () {
    [$teacherUser, , $student, $session] = createAttendanceScanContext();
    $payload = ['qr_payload' => $student->qr_code_token];
    $url = route('teacher.sessions.attendance.store', $session);

    $first = $this->actingAs($teacherUser)->postJson($url, $payload);
    $second = $this->actingAs($teacherUser)->postJson($url, $payload);

    $first->assertOk()->assertJson(['status' => 'success']);
    $second->assertOk()->assertJson(['status' => 'already_recorded']);
    expect(AttendanceLog::query()->where('lecture_session_id', $session->id)->where('student_id', $student->id)->count())->toBe(1);
});
