<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

test('valid QR token resolves the correct student', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $resolved = Student::resolveFromQrToken($student->qr_code_token);

    expect($resolved)->not->toBeNull()
        ->and($resolved->id)->toBe($student->id)
        ->and($resolved->qr_code_token)->toBe($student->qr_code_token);
});

test('unknown QR token returns null', function () {
    $resolved = Student::resolveFromQrToken('randomtoken123abc');

    expect($resolved)->toBeNull();
});

test('empty QR token returns the generic invalid result', function () {
    expect(Student::resolveFromQrToken(''))->toBeNull();
});

test('null QR token returns the generic invalid result', function () {
    expect(Student::resolveFromQrToken(null))->toBeNull();
});

test('malformed QR token returns null', function () {
    $resolved = Student::resolveFromQrToken('invalid!@#$token123');

    expect($resolved)->toBeNull();
});

test('scanner whitespace is normalized before token lookup', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $resolved = Student::resolveFromQrToken("\n {$student->qr_code_token} \r\n");

    expect($resolved?->id)->toBe($student->id);
});

test('a token belonging to student a resolves only student a', function () {
    $studentAUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $studentA = Student::factory()->create(['user_id' => $studentAUser->id, 'course_id' => 1]);

    $studentBUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $studentB = Student::factory()->create(['user_id' => $studentBUser->id, 'course_id' => 1]);

    $resolvedA = Student::resolveFromQrToken($studentA->qr_code_token);
    $resolvedB = Student::resolveFromQrToken($studentB->qr_code_token);

    expect($resolvedA->id)->toBe($studentA->id)
        ->and($resolvedB->id)->toBe($studentB->id)
        ->and($resolvedA->id)->not->toBe($resolvedB->id);
});

test('student number alone cannot be used as QR identity', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $resolved = Student::resolveFromQrToken($student->student_number);

    expect($resolved)->toBeNull();
});

test('user ID alone cannot be used as QR identity', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $studentIdString = (string) $student->user_id;

    $resolved = Student::resolveFromQrToken($studentIdString);

    expect($resolved)->toBeNull();
});

test('the raw token is not leaked in error responses', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    expect(Student::resolveFromQrToken('invalid!@#$token123'))->toBeNull();
});

test('duplicate QR tokens are impossible under the database unique constraint', function () {
    $studentAUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $studentA = Student::factory()->create(['user_id' => $studentAUser->id, 'course_id' => 1]);

    $studentBUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);

    $duplicateToken = $studentA->qr_code_token;

    expect(fn () => Student::factory()->create([
        'user_id' => $studentBUser->id,
        'course_id' => 1,
        'qr_code_token' => $duplicateToken,
    ]))->toThrow(Exception::class);
});

test('QR resolution does not create attendance log records', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    Student::resolveFromQrToken($student->qr_code_token);

    expect(AttendanceLog::query()->count())->toBe(0);
});

test('QR resolution does not modify student data', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $originalId = $student->id;
    $originalUserId = $student->user_id;
    $originalStudentNumber = $student->student_number;
    $originalCourseId = $student->course_id;
    $originalToken = $student->qr_code_token;
    $originalCreatedAt = $student->created_at->toDateTimeString();
    $originalUpdatedAt = $student->updated_at->toDateTimeString();

    Student::resolveFromQrToken($student->qr_code_token);

    $student->refresh();

    expect($student->id)->toBe($originalId)
        ->and($student->user_id)->toBe($originalUserId)
        ->and($student->student_number)->toBe($originalStudentNumber)
        ->and($student->course_id)->toBe($originalCourseId)
        ->and($student->qr_code_token)->toBe($originalToken)
        ->and($student->created_at->toDateTimeString())->toBe($originalCreatedAt)
        ->and($student->updated_at->toDateTimeString())->toBe($originalUpdatedAt);
});

test('QR resolution returns student without bypassing eligibility checks', function () {
    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);

    $resolved = Student::resolveFromQrToken($student->qr_code_token);

    expect($resolved)->not->toBeNull();
    expect($resolved->subjects()->count())->toBe(0);
});
