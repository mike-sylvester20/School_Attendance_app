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

function createProfileStudent(string $firstName = 'Profile', string $lastName = 'Student'): User
{
    $user = User::factory()->create([
        'first_name' => $firstName,
        'last_name' => $lastName,
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);

    Student::factory()->create([
        'user_id' => $user->id,
        'course_id' => 1,
    ]);

    return $user;
}

test('student can view their own profile and academic information', function () {
    $studentUser = createProfileStudent('Ada', 'Student');
    $subject = Subject::factory()->create([
        'course_id' => 1,
        'name' => 'Algorithms',
        'code' => 'CS201',
    ]);
    $studentUser->student->subjects()->attach($subject->id);

    $response = $this->actingAs($studentUser)->get(route('student.profile'));

    $response->assertOk()
        ->assertSee('Profile &amp; Academic Information', false)
        ->assertSee('Ada Student')
        ->assertSee($studentUser->email)
        ->assertSee($studentUser->student->student_number)
        ->assertSee('Default Course')
        ->assertSee('Default Faculty')
        ->assertSee('Algorithms')
        ->assertSee('CS201')
        ->assertSee('Attendance analysis')
        ->assertSee('Overall attendance')
        ->assertDontSee($studentUser->student->qr_code_token);
});

test('student profile shows detailed attendance analysis by subject', function () {
    $studentUser = createProfileStudent();
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['course_id' => 1, 'name' => 'Databases', 'code' => 'CS302']);

    foreach ([AttendanceStatus::Present, AttendanceStatus::Absent] as $status) {
        $session = LectureSession::factory()->create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'scheduled_at' => now()->subDays(2),
        ]);
        AttendanceLog::factory()->create([
            'student_id' => $studentUser->student->id,
            'lecture_session_id' => $session->id,
            'status' => $status,
        ]);
    }

    $response = $this->actingAs($studentUser)->get(route('student.profile'));

    $response->assertOk()
        ->assertSee('Databases')
        ->assertSee('1/2 (50%)')
        ->assertSee('Absent')
        ->assertDontSee('Back to Dashboard');
});

test('student profile is read only and resolves identity from authentication', function () {
    $studentUser = createProfileStudent('Authenticated', 'Student');
    $otherStudentUser = createProfileStudent('Other', 'Student');

    $response = $this->actingAs($studentUser)->get(route('student.profile', [
        'student_id' => $otherStudentUser->student->id,
    ]));

    $response->assertOk()
        ->assertSee('Authenticated Student')
        ->assertDontSee('Other Student')
        ->assertSee($studentUser->student->student_number);
});

test('student profile handles an empty subject enrollment list', function () {
    $studentUser = createProfileStudent();

    $response = $this->actingAs($studentUser)->get(route('student.profile'));

    $response->assertOk()
        ->assertSee('No subjects are currently enrolled.');
});

test('unauthenticated user cannot view student profile', function () {
    $this->get(route('student.profile'))->assertRedirect('/login');
});

test('teacher cannot view student profile', function () {
    $teacher = Teacher::factory()->create();

    $this->actingAs($teacher->user)
        ->get(route('student.profile'))
        ->assertForbidden();
});

test('admin cannot view student profile', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);

    $this->actingAs($admin)
        ->get(route('student.profile'))
        ->assertForbidden();
});
