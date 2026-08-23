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

function createStudentPortalUser(string $firstName = 'Portal'): User
{
    $user = User::factory()->create([
        'first_name' => $firstName,
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);

    Student::factory()->create([
        'user_id' => $user->id,
        'course_id' => 1,
    ]);

    return $user;
}

function createStudentDashboardRecord(User $studentUser, string $subjectName, string $scheduledAt, AttendanceStatus $status = AttendanceStatus::Present): void
{
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['course_id' => 1, 'name' => $subjectName]);
    $session = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'scheduled_at' => $scheduledAt,
    ]);

    AttendanceLog::factory()->create([
        'student_id' => $studentUser->student->id,
        'lecture_session_id' => $session->id,
        'status' => $status,
        'scanned_at' => $scheduledAt,
    ]);
}

test('authenticated student can access the student dashboard', function () {
    $student = createStudentPortalUser();

    $response = $this->actingAs($student)->get(route('student.dashboard'));

    $response->assertOk()
        ->assertSee('Student Dashboard')
        ->assertSee('Default Faculty')
        ->assertSee('Default Course')
        ->assertSee('data-attendance-chart', false)
        ->assertDontSee('Portal navigation')
        ->assertDontSee('Your account');
});

test('student dashboard shows only the two most recent attended sessions and links to history', function () {
    $student = createStudentPortalUser();
    createStudentDashboardRecord($student, 'Old Subject', '2026-08-10 09:00:00');
    createStudentDashboardRecord($student, 'Middle Subject', '2026-08-15 09:00:00');
    createStudentDashboardRecord($student, 'Newest Subject', '2026-08-20 09:00:00');
    createStudentDashboardRecord($student, 'Absent Subject', '2026-08-21 09:00:00', AttendanceStatus::Absent);

    $response = $this->actingAs($student)->get(route('student.dashboard'));

    $response->assertOk()
        ->assertSee('Newest Subject')
        ->assertSee('Middle Subject')
        ->assertDontSee('Old Subject')
        ->assertSee('href="'.route('student.attendance').'"', false)
        ->assertSee('&quot;attended&quot;:3', false)
        ->assertSee('&quot;total&quot;:4', false)
        ->assertSee('75%');
});

test('unauthenticated user cannot access the student dashboard', function () {
    $response = $this->get(route('student.dashboard'));

    $response->assertRedirect('/login');
});

test('teacher cannot access the student dashboard', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($teacher->user)
        ->get(route('student.dashboard'))
        ->assertForbidden();
});

test('admin cannot access the student dashboard', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($admin)
        ->get(route('student.dashboard'))
        ->assertForbidden();
});

test('student dashboard resolves the authenticated student identity', function () {
    $student = createStudentPortalUser('Own Identity');
    $otherStudent = createStudentPortalUser('Other Identity');

    $response = $this->actingAs($student)->get(route('student.dashboard'));

    $response->assertSee('Own Identity')
        ->assertDontSee('Other Identity');
    expect($otherStudent->student->student_number)->not->toBe($student->student->student_number);
});

test('student dashboard does not accept a browser supplied student ID', function () {
    $student = createStudentPortalUser('Authenticated Student');
    $otherStudent = createStudentPortalUser('Other Student');

    $response = $this->actingAs($student)->get(route('student.dashboard', [
        'student_id' => $otherStudent->student->id,
    ]));

    $response->assertOk()
        ->assertSee('Authenticated Student')
        ->assertDontSee('Other Student');
});
