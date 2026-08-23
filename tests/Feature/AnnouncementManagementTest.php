<?php

use App\Enums\AnnouncementCategory;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\BroadcastAnnouncement;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createManagementSubject(string $name): Subject
{
    return Subject::factory()->create(['course_id' => 1, 'name' => $name, 'code' => strtoupper(substr($name, 0, 3)).'101']);
}

function createManagementTeacher(): Teacher
{
    return Teacher::factory()->create();
}

function createManagementAnnouncement(array $attributes = []): BroadcastAnnouncement
{
    return BroadcastAnnouncement::factory()->create(array_merge([
        'title' => 'Existing announcement',
        'content' => 'Existing content',
        'category' => AnnouncementCategory::GeneralNotice,
    ], $attributes));
}

test('teacher can create an announcement for a subject they teach', function () {
    $teacher = createManagementTeacher();
    $subject = createManagementSubject('Algorithms');
    $teacher->subjects()->attach($subject->id);

    $response = $this->actingAs($teacher->user)->post(route('announcements.store'), [
        'title' => 'Subject update',
        'content' => 'Review the next topic.',
        'category' => AnnouncementCategory::SessionUpdate->value,
        'subject_id' => $subject->id,
    ]);

    $response->assertRedirect(route('announcements.index'));
    $this->assertDatabaseHas('broadcast_announcements', [
        'title' => 'Subject update',
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'lecture_session_id' => null,
    ]);
});

test('teacher can create an announcement for a session they own', function () {
    $teacher = createManagementTeacher();
    $subject = createManagementSubject('Algorithms');
    $teacher->subjects()->attach($subject->id);
    $session = LectureSession::factory()->create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);

    $this->actingAs($teacher->user)->post(route('announcements.store'), [
        'title' => 'Session update',
        'content' => 'Bring your notes.',
        'category' => AnnouncementCategory::SessionUpdate->value,
        'lecture_session_id' => $session->id,
    ])->assertRedirect(route('announcements.index'));

    $this->assertDatabaseHas('broadcast_announcements', [
        'title' => 'Session update',
        'teacher_id' => $teacher->id,
        'lecture_session_id' => $session->id,
    ]);
});

test('teacher cannot scope an announcement to another teachers subject or session', function () {
    $teacher = createManagementTeacher();
    $otherTeacher = createManagementTeacher();
    $otherSubject = createManagementSubject('Networks');
    $otherTeacher->subjects()->attach($otherSubject->id);
    $otherSession = LectureSession::factory()->create(['teacher_id' => $otherTeacher->id, 'subject_id' => $otherSubject->id]);

    $payload = [
        'title' => 'Unauthorized',
        'content' => 'Should not persist.',
        'category' => AnnouncementCategory::GeneralNotice->value,
        'subject_id' => $otherSubject->id,
        'lecture_session_id' => $otherSession->id,
    ];

    $this->actingAs($teacher->user)->post(route('announcements.store'), $payload)->assertSessionHasErrors();
    expect(BroadcastAnnouncement::query()->where('title', 'Unauthorized')->exists())->toBeFalse();
});

test('teacher cannot create a general announcement', function () {
    $teacher = createManagementTeacher();

    $this->actingAs($teacher->user)->post(route('announcements.store'), [
        'title' => 'General teacher announcement',
        'content' => 'Not allowed.',
        'category' => AnnouncementCategory::GeneralNotice->value,
    ])->assertSessionHasErrors('subject_id');
});

test('admin can create general and any scoped announcements', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $sessionTeacher = createManagementTeacher();
    $subject = createManagementSubject('Algorithms');
    $session = LectureSession::factory()->create(['teacher_id' => $sessionTeacher->id, 'subject_id' => $subject->id]);

    $this->actingAs($admin)->post(route('announcements.store'), [
        'title' => 'Admin general',
        'content' => 'Everyone should read this.',
        'category' => AnnouncementCategory::GeneralNotice->value,
    ])->assertRedirect(route('announcements.index'));

    $this->actingAs($admin)->post(route('announcements.store'), [
        'title' => 'Admin scoped',
        'content' => 'Scoped update.',
        'category' => AnnouncementCategory::Exam->value,
        'subject_id' => $subject->id,
        'lecture_session_id' => $session->id,
    ])->assertRedirect(route('announcements.index'));

    expect(BroadcastAnnouncement::query()->whereIn('title', ['Admin general', 'Admin scoped'])->count())->toBe(2);
});

test('students cannot create announcements', function () {
    $student = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);

    $this->actingAs($student)->get(route('announcements.create'))->assertForbidden();
    $this->actingAs($student)->post(route('announcements.store'))->assertForbidden();
});

test('announcement validation rejects missing fields and invalid category', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);

    $this->actingAs($admin)->post(route('announcements.store'), [])->assertSessionHasErrors(['title', 'content', 'category']);
    $this->actingAs($admin)->post(route('announcements.store'), [
        'title' => 'Invalid category',
        'content' => 'Content',
        'category' => 'invalid',
    ])->assertSessionHasErrors('category');
});

test('creator can edit their announcement but cannot change it to an unauthorized scope', function () {
    $teacher = createManagementTeacher();
    $subject = createManagementSubject('Algorithms');
    $teacher->subjects()->attach($subject->id);
    $announcement = createManagementAnnouncement(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);
    $otherSubject = createManagementSubject('Networks');

    $this->actingAs($teacher->user)->put(route('announcements.update', $announcement), [
        'title' => 'Edited title',
        'content' => 'Edited content',
        'category' => AnnouncementCategory::Quiz->value,
        'subject_id' => $subject->id,
    ])->assertRedirect(route('announcements.show', $announcement));

    $this->actingAs($teacher->user)->put(route('announcements.update', $announcement), [
        'title' => 'Unauthorized edit',
        'content' => 'Should not persist.',
        'category' => AnnouncementCategory::Quiz->value,
        'subject_id' => $otherSubject->id,
    ])->assertSessionHasErrors('subject_id');
});

test('another teacher cannot edit or delete the announcement', function () {
    $teacher = createManagementTeacher();
    $otherTeacher = createManagementTeacher();
    $announcement = createManagementAnnouncement(['teacher_id' => $teacher->id]);

    $this->actingAs($otherTeacher->user)->get(route('announcements.edit', $announcement))->assertForbidden();
    $this->actingAs($otherTeacher->user)->put(route('announcements.update', $announcement))->assertForbidden();
    $this->actingAs($otherTeacher->user)->delete(route('announcements.destroy', $announcement))->assertForbidden();
});

test('creator and admin can delete announcements', function () {
    $teacher = createManagementTeacher();
    $announcement = createManagementAnnouncement(['teacher_id' => $teacher->id]);

    $this->actingAs($teacher->user)->delete(route('announcements.destroy', $announcement))->assertRedirect(route('announcements.index'));
    $this->assertDatabaseMissing('broadcast_announcements', ['id' => $announcement->id]);

    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $second = createManagementAnnouncement();
    $this->actingAs($admin)->delete(route('announcements.destroy', $second))->assertRedirect(route('announcements.index'));
    $this->assertDatabaseMissing('broadcast_announcements', ['id' => $second->id]);
});

test('announcement management does not create notifications or attendance changes', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $notificationCount = SystemNotification::query()->count();
    $announcementCount = BroadcastAnnouncement::query()->count();

    $this->actingAs($admin)->post(route('announcements.store'), [
        'title' => 'No downstream event',
        'content' => 'No notification should be created.',
        'category' => AnnouncementCategory::GeneralNotice->value,
    ])->assertRedirect();

    expect(SystemNotification::query()->count())->toBe($notificationCount)
        ->and(BroadcastAnnouncement::query()->count())->toBe($announcementCount + 1);
});
