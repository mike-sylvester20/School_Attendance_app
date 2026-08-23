<?php

use App\Enums\AnnouncementCategory;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\BroadcastAnnouncement;
use App\Models\Course;
use App\Models\Faculty;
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

function createAnnouncementSubject(string $name = 'Algorithms'): Subject
{
    return Subject::factory()->create(['course_id' => 1, 'name' => $name, 'code' => strtoupper(substr($name, 0, 3)).'101']);
}

function createAnnouncementStudent(): Student
{
    $user = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);

    return Student::factory()->create(['user_id' => $user->id, 'course_id' => 1]);
}

function createAnnouncement(array $attributes = []): BroadcastAnnouncement
{
    return BroadcastAnnouncement::factory()->create(array_merge([
        'title' => 'General update',
        'category' => AnnouncementCategory::GeneralNotice,
        'content' => 'Important announcement content.',
    ], $attributes));
}

test('admin teacher and student can access announcement lists', function (UserRole $role) {
    $user = User::factory()->create(['role' => $role, 'status' => UserStatus::Active]);
    createAnnouncement();

    $this->actingAs($user)->get(route('announcements.index'))->assertOk()->assertSee('General update');
})->with([UserRole::Admin, UserRole::Teacher, UserRole::Student]);

test('unauthenticated and inactive users are rejected', function () {
    $this->get(route('announcements.index'))->assertRedirect('/login');

    $inactive = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Inactive]);
    $this->actingAs($inactive)->get(route('announcements.index'))->assertRedirect('/login');
});

test('general announcements are visible to all roles', function () {
    $announcement = createAnnouncement();

    foreach ([UserRole::Admin, UserRole::Teacher, UserRole::Student] as $role) {
        $user = User::factory()->create(['role' => $role, 'status' => UserStatus::Active]);
        $this->actingAs($user)->get(route('announcements.index'))->assertSee($announcement->title);
        $this->actingAs($user)->get(route('announcements.show', $announcement))->assertOk()->assertSee($announcement->content);
    }
});

test('students see only general and enrolled-subject announcements', function () {
    $student = createAnnouncementStudent();
    $subject = createAnnouncementSubject();
    $student->subjects()->attach($subject->id);
    $visible = createAnnouncement(['title' => 'Enrolled notice', 'subject_id' => $subject->id]);
    $hidden = createAnnouncement(['title' => 'Unrelated notice', 'subject_id' => createAnnouncementSubject('Networks')->id]);
    $general = createAnnouncement(['title' => 'Everyone notice']);

    $response = $this->actingAs($student->user)->get(route('announcements.index'));

    $response->assertSee($visible->title)->assertSee($general->title)->assertDontSee($hidden->title);
});

test('teachers see their relevant announcements but not unrelated teacher announcements', function () {
    $teacher = Teacher::factory()->create();
    $otherTeacher = Teacher::factory()->create();
    $subject = createAnnouncementSubject();
    $teacher->subjects()->attach($subject->id);
    $visible = createAnnouncement(['title' => 'Teacher notice', 'teacher_id' => $teacher->id]);
    $hidden = createAnnouncement(['title' => 'Other teacher notice', 'teacher_id' => $otherTeacher->id, 'subject_id' => createAnnouncementSubject('Networks')->id]);

    $response = $this->actingAs($teacher->user)->get(route('announcements.index'));

    $response->assertSee($visible->title)->assertDontSee($hidden->title);
});

test('authorized user can open announcement detail and unauthorized student cannot', function () {
    $subject = createAnnouncementSubject();
    $student = createAnnouncementStudent();
    $student->subjects()->attach($subject->id);
    $visible = createAnnouncement(['subject_id' => $subject->id, 'title' => 'Visible detail']);
    $hidden = createAnnouncement(['subject_id' => createAnnouncementSubject('Networks')->id, 'title' => 'Hidden detail']);

    $this->actingAs($student->user)->get(route('announcements.show', $visible))->assertOk()->assertSee($visible->content);
    $this->actingAs($student->user)->get(route('announcements.show', $hidden))->assertForbidden();
});

test('query parameters cannot change announcement visibility', function () {
    $student = createAnnouncementStudent();
    $subject = createAnnouncementSubject();
    $student->subjects()->attach($subject->id);
    $visible = createAnnouncement(['title' => 'Visible query result', 'subject_id' => $subject->id]);
    $hidden = createAnnouncement(['title' => 'Hidden query result', 'subject_id' => createAnnouncementSubject('Networks')->id]);

    $this->actingAs($student->user)->get(route('announcements.index', [
        'student_id' => $hidden->id,
        'subject_id' => $hidden->subject_id,
        'teacher_id' => 999999,
        'lecture_session_id' => 999999,
    ]))->assertOk()->assertSee($visible->title)->assertDontSee($hidden->title);
});

test('announcement list handles an empty visible scope', function () {
    $student = createAnnouncementStudent();
    $subject = createAnnouncementSubject();
    createAnnouncement(['subject_id' => $subject->id]);

    $this->actingAs($student->user)->get(route('announcements.index'))->assertOk()->assertSee('No announcements available.');
});

test('announcement viewing exposes no internal identifiers', function () {
    $announcement = createAnnouncement();
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);

    $this->actingAs($admin)->get(route('announcements.index'))->assertOk()
        ->assertDontSee('teacher_id')->assertDontSee('subject_id')->assertDontSee('lecture_session_id');

    expect($announcement->fresh()->title)->toBe('General update');
});
