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

test('excused correction is reflected in teacher, admin, and student views', function () {
    $faculty = Faculty::create(['name' => 'Audit Faculty', 'code' => 'AUD999']);
    $course = Course::create(['faculty_id' => $faculty->id, 'name' => 'Audit Course', 'code' => 'AUDC999']);

    $teacherUser = User::factory()->create(['role' => UserRole::Teacher, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id, 'faculty_id' => $faculty->id]);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    $student = Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => $course->id]);

    $subject = Subject::factory()->create(['course_id' => $course->id, 'name' => 'Audit Subject', 'code' => 'AUDS999']);
    $teacher->subjects()->attach($subject->id);
    $student->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Completed,
        'scheduled_at' => '2026-08-20 09:00:00',
    ]);

    $attendance = AttendanceLog::create([
        'lecture_session_id' => $session->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present,
        'scanned_at' => '2026-08-20 09:05:00',
    ]);

    $attendance->correct($teacherUser, AttendanceStatus::Excused->value, 'Audit check');

    $teacherResponse = $this->actingAs($teacherUser)->get(route('teacher.sessions.attendance-report', $session));
    $teacherResponse->assertOk();
    $teacherResponse->assertSee('Excused');

    $adminUser = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $adminResponse = $this->actingAs($adminUser)->get(route('admin.attendance.index'));
    $adminResponse->assertOk();
    $adminResponse->assertSee('Excused');

    $studentResponse = $this->actingAs($studentUser)->get(route('student.attendance'));
    $studentResponse->assertOk();
    $studentResponse->assertSee('Excused');

    expect($attendance->fresh()->status)->toBe(AttendanceStatus::Excused);
});
