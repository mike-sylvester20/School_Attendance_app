<?php

use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\AttendanceStatus;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Database\QueryException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createHardeningContext(SessionStatus $status = SessionStatus::ScanningActive): array
{
    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id, 'faculty_id' => 1]);
    $subject = Subject::factory()->create(['course_id' => 1]);
    $teacher->subjects()->attach($subject->id);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => $status,
    ]);

    return [$teacherUser, $teacher, $student, $session];
}

test('wrong owner receives the application unauthorized session response', function () {
    [, , $student, $session] = createHardeningContext();
    $otherTeacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    Teacher::factory()->create(['user_id' => $otherTeacherUser->id, 'faculty_id' => 1]);

    $response = $this->actingAs($otherTeacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertForbidden()->assertExactJson(['status' => 'unauthorized_session']);
});

test('inactive session is rejected before QR resolution', function () {
    [$teacherUser, , , $session] = createHardeningContext(SessionStatus::Completed);
    Log::spy();

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => 'not-a-token']
    );

    $response->assertStatus(422)->assertExactJson(['status' => 'session_not_active']);
    Log::shouldHaveReceived('notice')->withArgs(function (string $message, array $context) use ($session): bool {
        return $message === 'attendance.scan.session_not_active'
            && $context['lecture_session_id'] === $session->id;
    })->once();
});

test('invalid QR on an active session returns invalid QR and logs no raw token', function () {
    [$teacherUser, , , $session] = createHardeningContext();
    Log::spy();
    $payload = 'invalid-qr-secret';

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $payload]
    );

    $response->assertStatus(422)->assertExactJson(['status' => 'invalid_qr']);
    Log::shouldHaveReceived('notice')->withArgs(function (string $message, array $context) use ($payload): bool {
        return $message === 'attendance.scan.invalid_qr'
            && ! in_array($payload, $context, true);
    })->once();
});

test('rate limiting allows legitimate scans and controls excessive requests', function () {
    [$teacherUser, , , $session] = createHardeningContext();
    Log::spy();
    RateLimiter::clear('attendance-scan:'.$teacherUser->id.':'.$session->id);

    for ($attempt = 1; $attempt <= 60; $attempt++) {
        $response = $this->actingAs($teacherUser)->postJson(
            route('teacher.sessions.attendance.store', $session),
            ['qr_payload' => 'unknown-token-'.$attempt]
        );

        expect($response->status())->toBe(422);
    }

    $blocked = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => 'unknown-token-61']
    );

    $blocked->assertStatus(429)->assertExactJson(['status' => 'rate_limited']);
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message): bool => $message === 'attendance.scan.rate_limited')->once();
});

test('student eligibility failures are logged with resolved student context', function () {
    [$teacherUser, , , $session] = createHardeningContext();
    $otherStudentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $otherStudent = Student::factory()->create(['user_id' => $otherStudentUser->id, 'course_id' => 1]);
    Log::spy();

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $otherStudent->qr_code_token]
    );

    $response->assertStatus(422)->assertExactJson(['status' => 'student_not_eligible']);
    Log::shouldHaveReceived('notice')->withArgs(function (string $message, array $context) use ($otherStudent): bool {
        return $message === 'attendance.scan.student_not_eligible'
            && $context['student_id'] === $otherStudent->id;
    })->once();
});

test('duplicate attendance is logged without exposing the QR token', function () {
    [$teacherUser, , $student, $session] = createHardeningContext();
    $payload = $student->qr_code_token;
    Log::spy();

    $url = route('teacher.sessions.attendance.store', $session);
    $this->actingAs($teacherUser)->postJson($url, ['qr_payload' => $payload])->assertOk();
    $this->actingAs($teacherUser)->postJson($url, ['qr_payload' => $payload])
        ->assertOk()
        ->assertExactJson(['status' => 'already_recorded']);

    Log::shouldHaveReceived('notice')->withArgs(function (string $message, array $context) use ($payload): bool {
        return $message === 'attendance.scan.already_recorded'
            && ! in_array($payload, $context, true);
    })->once();
});

test('unexpected attendance errors return controlled JSON and are logged', function () {
    [$teacherUser, , $student, $session] = createHardeningContext();
    Log::spy();
    DB::shouldReceive('transaction')->once()->andThrow(new RuntimeException('internal database detail'));

    $response = $this->actingAs($teacherUser)->postJson(
        route('teacher.sessions.attendance.store', $session),
        ['qr_payload' => $student->qr_code_token]
    );

    $response->assertStatus(500)->assertExactJson(['status' => 'invalid_request']);
    expect($response->getContent())->not->toContain('internal database detail');
    Log::shouldHaveReceived('error')->withArgs(function (string $message, array $context): bool {
        return $message === 'attendance.scan.unexpected_error'
            && $context['exception'] instanceof RuntimeException;
    })->once();
});

test('database uniqueness remains authoritative for duplicate attendance attempts', function () {
    [$teacherUser, , $student, $session] = createHardeningContext();
    $url = route('teacher.sessions.attendance.store', $session);

    $this->actingAs($teacherUser)->postJson($url, ['qr_payload' => $student->qr_code_token])->assertOk();

    expect(fn () => AttendanceLog::query()->create([
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present,
        'scanned_at' => now(),
    ]))->toThrow(QueryException::class);

    expect(AttendanceLog::query()
        ->where('lecture_session_id', $session->id)
        ->where('student_id', $student->id)
        ->count())->toBe(1);
});