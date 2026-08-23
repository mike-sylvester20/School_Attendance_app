<?php

use App\Enums\AnnouncementCategory;
use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\BroadcastAnnouncement;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\User;
use App\Services\AnnouncementNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createDeliverySubject(string $name = 'Algorithms'): Subject
{
    return Subject::factory()->create(['course_id' => 1, 'name' => $name, 'code' => strtoupper(substr($name, 0, 3)).'101']);
}

function createDeliveryStudent(UserStatus $status = UserStatus::Active): Student
{
    $user = User::factory()->create(['role' => UserRole::Student, 'status' => $status]);

    return Student::factory()->create(['user_id' => $user->id, 'course_id' => 1]);
}

function createDeliveryAnnouncement(array $attributes = []): BroadcastAnnouncement
{
    return BroadcastAnnouncement::factory()->create(array_merge([
        'title' => 'Delivery announcement',
        'content' => 'Read this announcement.',
        'category' => AnnouncementCategory::GeneralNotice,
    ], $attributes));
}

test('scoped creation notifies enrolled students but not other teachers or unrelated students', function () {
    $teacher = Teacher::factory()->create();
    $otherTeacher = Teacher::factory()->create();
    $subject = createDeliverySubject();
    $teacher->subjects()->attach($subject->id);
    $otherTeacher->subjects()->attach($subject->id);
    $enrolled = createDeliveryStudent();
    $enrolled->subjects()->attach($subject->id);
    $unrelated = createDeliveryStudent();
    $announcement = createDeliveryAnnouncement(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);

    app(AnnouncementNotifier::class)->deliver($announcement, $teacher->user);

    expect(SystemNotification::query()->where('announcement_id', $announcement->id)->count())->toBe(1);
    $notification = SystemNotification::query()->first();
    expect($notification->user_id)->toBe($enrolled->user_id)
        ->and($notification->sender_id)->toBe($teacher->user_id)
        ->and($notification->type)->toBe(NotificationType::AdminBroadcast)
        ->and($unrelated->user_id)->not->toBe($notification->user_id)
        ->and($otherTeacher->user_id)->not->toBe($notification->user_id);
});

test('scoped session creation notifies students enrolled in the session subject', function () {
    $teacher = Teacher::factory()->create();
    $subject = createDeliverySubject();
    $student = createDeliveryStudent();
    $student->subjects()->attach($subject->id);
    $session = LectureSession::factory()->create(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);
    $announcement = createDeliveryAnnouncement(['teacher_id' => $teacher->id, 'lecture_session_id' => $session->id]);

    $this->actingAs($teacher->user)->post(route('announcements.store'), [
        'title' => $announcement->title,
        'content' => $announcement->content,
        'category' => $announcement->category->value,
        'lecture_session_id' => $session->id,
    ]);

    $created = BroadcastAnnouncement::query()->latest('id')->first();
    expect(SystemNotification::query()->where('announcement_id', $created->id)->where('user_id', $student->user_id)->exists())->toBeTrue();
});

test('general creation notifies every active user except the creator', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create();
    $student = createDeliveryStudent();
    $inactive = createDeliveryStudent(UserStatus::Inactive);
    $announcement = createDeliveryAnnouncement();

    app(AnnouncementNotifier::class)->deliver($announcement, $admin);

    $recipientIds = SystemNotification::query()->where('announcement_id', $announcement->id)->pluck('user_id')->all();
    expect($recipientIds)->toContain($teacher->user_id)
        ->and($recipientIds)->toContain($student->user_id)
        ->not->toContain($admin->id)
        ->not->toContain($inactive->user_id)
        ->and(count($recipientIds))->toBe(2);
});

test('editing an announcement does not create additional notifications', function () {
    $teacher = Teacher::factory()->create();
    $subject = createDeliverySubject();
    $student = createDeliveryStudent();
    $student->subjects()->attach($subject->id);
    $announcement = createDeliveryAnnouncement(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);
    app(AnnouncementNotifier::class)->deliver($announcement, $teacher->user);

    $before = SystemNotification::query()->where('announcement_id', $announcement->id)->count();
    $this->actingAs($teacher->user)->put(route('announcements.update', $announcement), [
        'title' => 'Edited delivery announcement',
        'content' => 'Edited content.',
        'category' => $announcement->category->value,
        'subject_id' => $subject->id,
    ])->assertRedirect();

    expect(SystemNotification::query()->where('announcement_id', $announcement->id)->count())->toBe($before);
});

test('duplicate delivery is prevented by the announcement recipient unique constraint', function () {
    $teacher = Teacher::factory()->create();
    $subject = createDeliverySubject();
    $student = createDeliveryStudent();
    $student->subjects()->attach($subject->id);
    $announcement = createDeliveryAnnouncement(['teacher_id' => $teacher->id, 'subject_id' => $subject->id]);
    $notifier = app(AnnouncementNotifier::class);

    $notifier->deliver($announcement, $teacher->user);
    $notifier->deliver($announcement, $teacher->user);

    expect(SystemNotification::query()->where('announcement_id', $announcement->id)->count())->toBe(1);
});

test('delivery preserves unrelated attendance and announcement data and maps notification fields', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $recipient = createDeliveryStudent();
    $announcement = createDeliveryAnnouncement();
    $beforeTitle = $announcement->title;

    app(AnnouncementNotifier::class)->deliver($announcement, $admin);

    $notification = SystemNotification::query()->where('announcement_id', $announcement->id)->first();
    expect($notification->announcement_id)->toBe($announcement->id)
        ->and($notification->sender_id)->toBe($admin->id)
        ->and($notification->title)->toBe($announcement->title)
        ->and($notification->message)->toBe($announcement->content)
        ->and($notification->is_read)->toBeFalse()
        ->and($announcement->fresh()->title)->toBe($beforeTitle)
        ->and($recipient->user_id)->toBe($notification->user_id);
});
