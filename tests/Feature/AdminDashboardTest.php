<?php

declare(strict_types=1);

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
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

test('admin dashboard renders institution stats and clickable detail links', function () {
    $faculty = Faculty::factory()->create();
    $course = Course::factory()->create(['faculty_id' => $faculty->id]);
    $teacher = Teacher::factory()->create(['faculty_id' => $faculty->id]);
    $subject = Subject::factory()->create(['course_id' => $course->id]);
    $teacher->subjects()->attach($subject);
    $student = Student::factory()->create(['course_id' => $course->id]);
    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::ScanningActive,
    ]);
    AttendanceLog::factory()->create([
        'student_id' => $student->id,
        'lecture_session_id' => $session->id,
        'status' => AttendanceStatus::Present,
    ]);
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertViewHas('stats.students', 1)
        ->assertViewHas('stats.teachers', 1)
        ->assertViewHas('stats.subjects', 1)
        ->assertViewHas('stats.activeSessions', 1)
        ->assertViewHas('stats.attendanceTotal', 1)
        ->assertViewHas('stats.attendancePercentage', 100)
        ->assertSee('Total students')
        ->assertSee('Total teachers')
        ->assertSee('Total subjects')
        ->assertSee('Active sessions')
        ->assertSee('Overall attendance')
        ->assertSee('href="'.route('admin.students.index').'"', false)
        ->assertSee('href="'.route('admin.teachers.index').'"', false)
        ->assertSee('href="'.route('admin.subjects.index').'"', false)
        ->assertSee('href="'.route('admin.attendance.index').'"', false);
});

test('admin dashboard quick tools route correctly and manage teachers is not destructive', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Add Teacher')
        ->assertSee('Manage Teachers')
        ->assertSee('Search for Teacher')
        ->assertSee('href="'.route('admin.teachers.create').'"', false)
        ->assertSee('href="'.route('admin.teachers.index').'"', false)
        ->assertSee('action="'.route('admin.dashboard').'"', false)
        ->assertSee('href="'.route('notifications.index').'"', false)
        ->assertDontSee('admin.teachers.destroy');
});

test('admin dashboard teacher search matches name and email case insensitively', function () {
    $matching = Teacher::factory()->create();
    $matching->user->update([
        'first_name' => 'Avery',
        'last_name' => 'Searchable',
        'email' => 'avery@example.com',
    ]);
    $other = Teacher::factory()->create();
    $other->user->update(['first_name' => 'Different', 'email' => 'different@example.com']);

    $response = $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.dashboard', ['teacher_search' => 'AVERY@EXAMPLE.COM']));

    $response->assertOk()
        ->assertSee('Avery Searchable')
        ->assertSee('avery@example.com')
        ->assertDontSee('Different')
        ->assertViewHas('teacherSearch', 'AVERY@EXAMPLE.COM');
});

test('only active admins can access the admin dashboard', function () {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->student()->create();
    $inactiveAdmin = User::factory()->admin()->create(['status' => UserStatus::Inactive]);

    $this->get(route('admin.dashboard'))->assertRedirect('/login');
    $this->actingAs($teacher)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($student)->get(route('admin.dashboard'))->assertForbidden();
    $this->actingAs($inactiveAdmin)->get(route('admin.dashboard'))->assertRedirect('/login');
});
