<?php

use App\Enums\NotificationType;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectEnrollment;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\TeacherSubject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function smokeStudent(): Student
{
    return Student::factory()->create();
}

test('teacher boundaries prevent access to another teacher session and report', function () {
    $teacher = Teacher::factory()->create();
    $otherTeacher = Teacher::factory()->create();
    $otherSubject = Subject::factory()->create();
    $otherSession = LectureSession::factory()->create([
        'teacher_id' => $otherTeacher->id,
        'subject_id' => $otherSubject->id,
        'session_status' => SessionStatus::Scheduled,
    ]);

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.show', $otherSession))
        ->assertForbidden();

    $this->actingAs($teacher->user)
        ->get(route('teacher.sessions.attendance-report', $otherSession))
        ->assertForbidden();
});

test('student boundaries prevent unenrolled session access and student ID manipulation', function () {
    $studentA = smokeStudent();
    $studentB = smokeStudent();
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Scheduled,
    ]);

    $this->actingAs($studentA->user)
        ->get(route('teacher.sessions.show', $session))
        ->assertForbidden();

    $this->actingAs($studentA->user)
        ->get('/student/attendance/'.$studentB->id)
        ->assertNotFound();
});

test('bulk teacher assignment sends one combined notification for new subjects only', function () {
    $admin = User::factory()->admin()->create();
    $teacher = Teacher::factory()->create();
    $subjects = Subject::factory(2)->create();
    TeacherSubject::create(['teacher_id' => $teacher->id, 'subject_id' => $subjects[0]->id]);

    $this->actingAs($admin)->post(route('admin.teacher-subjects.store'), [
        'teacher_id' => $teacher->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ])->assertRedirect(route('admin.teacher-subjects.index'));

    $notifications = SystemNotification::query()
        ->where('user_id', $teacher->user_id)
        ->where('type', NotificationType::SubjectAssigned->value)
        ->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->message)->toBe(
            'You were assigned to the following subjects: '.$subjects[1]->name.'.',
        );
});

test('bulk student enrollment sends one combined notification for new subjects only', function () {
    $admin = User::factory()->admin()->create();
    $student = smokeStudent();
    $subjects = Subject::factory(2)->create();
    SubjectEnrollment::create(['student_id' => $student->id, 'subject_id' => $subjects[0]->id]);

    $this->actingAs($admin)->post(route('admin.enrollments.store'), [
        'student_id' => $student->id,
        'subject_ids' => $subjects->pluck('id')->all(),
    ])->assertRedirect(route('admin.enrollments.index'));

    $notifications = SystemNotification::query()
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::SubjectEnrolled->value)
        ->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->message)->toBe(
            'You were enrolled in the following subjects: '.$subjects[1]->name.'.',
        );
});

test('session creation notifies only active students enrolled in that subject', function () {
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $otherSubject = Subject::factory()->create();
    $enrolled = smokeStudent();
    $other = smokeStudent();
    $inactive = User::factory()->student()->create(['status' => UserStatus::Inactive]);
    $inactiveStudent = Student::factory()->create(['user_id' => $inactive->id]);
    $enrolled->subjects()->attach($subject->id);
    $other->subjects()->attach($otherSubject->id);
    $inactiveStudent->subjects()->attach($subject->id);
    $teacher->subjects()->attach($subject->id);

    $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 101',
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i'),
        'confirmation_mode' => 'immediate',
    ])->assertRedirect();

    $session = LectureSession::query()->latest('id')->firstOrFail();
    $notifications = SystemNotification::query()
        ->where('lecture_session_id', $session->id)
        ->where('type', NotificationType::SessionScheduled->value)
        ->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->user_id)->toBe($enrolled->user_id)
        ->and($notifications->first()->user_id)->not->toBe($other->user_id)
        ->and($notifications->first()->user_id)->not->toBe($inactiveStudent->user_id);
});
