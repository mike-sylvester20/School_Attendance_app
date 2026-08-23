<?php

use App\Enums\ConfirmationMode;
use App\Enums\AttendanceStatus;
use App\Enums\NotificationType;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\AttendanceLog;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\LectureSession;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Teacher;
use App\Models\User;
use App\Services\SessionLifecycleNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

function confirmationFixture(): array
{
    $faculty = Faculty::factory()->create();
    $course = Course::factory()->create(['faculty_id' => $faculty->id]);
    $subject = Subject::factory()->create(['course_id' => $course->id]);
    $teacher = Teacher::factory()->create(['faculty_id' => $faculty->id]);
    $teacher->subjects()->attach($subject->id);
    $student = Student::factory()->create(['course_id' => $course->id]);
    $student->subjects()->attach($subject->id);

    return [$teacher, $student, $subject];
}

test('teacher can create immediate and deferred sessions with the correct confirmation state', function () {
    [$teacher, $student, $subject] = confirmationFixture();

    $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 1',
        'scheduled_at' => now()->addDays(2)->format('Y-m-d H:i'),
        'confirmation_mode' => ConfirmationMode::Immediate->value,
    ])->assertRedirect(route('teacher.dashboard'));

    $immediate = LectureSession::query()->latest('id')->first();
    expect($immediate->confirmation_mode)->toBe(ConfirmationMode::Immediate)
        ->and($immediate->verification_status)->toBe(VerificationStatus::Verified)
        ->and($immediate->verified_at)->not->toBeNull()
        ->and($immediate->session_status)->toBe(SessionStatus::Scheduled);

    $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 2',
        'scheduled_at' => now()->addDays(3)->format('Y-m-d H:i'),
        'confirmation_mode' => ConfirmationMode::Deferred->value,
    ])->assertRedirect(route('teacher.dashboard'));

    $deferred = LectureSession::query()->latest('id')->first();
    expect($deferred->confirmation_mode)->toBe(ConfirmationMode::Deferred)
        ->and($deferred->verification_status)->toBe(VerificationStatus::Pending)
        ->and($deferred->verified_at)->toBeNull()
        ->and($deferred->session_status)->toBe(SessionStatus::Scheduled);
});

test('only the owning teacher can confirm a deferred session and students are notified', function () {
    [$teacher, $student, $subject] = confirmationFixture();
    $otherTeacher = Teacher::factory()->create();
    $session = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'confirmation_mode' => ConfirmationMode::Deferred,
        'verification_status' => VerificationStatus::Pending,
        'scheduled_at' => now()->addDays(2),
    ]);

    $this->actingAs($otherTeacher->user)->patch(route('teacher.sessions.confirm', $session))->assertForbidden();

    $this->actingAs($teacher->user)->patch(route('teacher.sessions.confirm', $session))
        ->assertRedirect(route('teacher.sessions.show', $session));

    expect($session->fresh()->verification_status)->toBe(VerificationStatus::Verified)
        ->and($session->fresh()->verified_at)->not->toBeNull();
    expect(SystemNotification::query()
        ->where('lecture_session_id', $session->id)
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::SessionConfirmed->value)
        ->count())->toBe(1);
});

test('confirmation reminder runs once for deferred sessions in the 24-hour window', function () {
    [$teacher, $student, $subject] = confirmationFixture();
    $now = Carbon::parse('2026-09-01 10:00:00');
    Carbon::setTestNow($now);
    $session = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'confirmation_mode' => ConfirmationMode::Deferred,
        'verification_status' => VerificationStatus::Pending,
        'scheduled_at' => $now->copy()->addHours(24),
    ]);

    $this->artisan('sessions:send-confirmation-reminders')->assertSuccessful();
    $this->artisan('sessions:send-confirmation-reminders')->assertSuccessful();

    expect(SystemNotification::query()
        ->where('lecture_session_id', $session->id)
        ->where('user_id', $teacher->user_id)
        ->where('type', NotificationType::SessionConfirmationReminder->value)
        ->count())->toBe(1)
        ->and($session->fresh()->reminder_sent_at)->not->toBeNull();
    Carbon::setTestNow();
});

test('student upcoming sessions show confirmation state and past attendance shows scan time', function () {
    [$teacher, $student, $subject] = confirmationFixture();
    $upcomingConfirmed = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'confirmation_mode' => ConfirmationMode::Immediate,
        'verification_status' => VerificationStatus::Verified,
        'scheduled_at' => now()->addDays(2),
    ]);
    $upcomingPending = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'confirmation_mode' => ConfirmationMode::Deferred,
        'verification_status' => VerificationStatus::Pending,
        'scheduled_at' => now()->addDays(3),
    ]);
    $past = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'scheduled_at' => now()->subDay(),
        'session_status' => SessionStatus::Completed,
    ]);
    AttendanceLog::factory()->create([
        'lecture_session_id' => $past->id,
        'student_id' => $student->id,
        'status' => AttendanceStatus::Present,
        'scanned_at' => '2026-08-31 09:17:42',
    ]);

    $this->actingAs($student->user)->get(route('student.sessions.upcoming'))
        ->assertOk()
        ->assertSee($upcomingConfirmed->subject->name)
        ->assertSee('Confirmed')
        ->assertSee('Awaiting confirmation')
        ->assertDontSee($past->scheduled_at->format('Y-m-d H:i'));

    $this->actingAs($student->user)->get(route('student.attendance'))
        ->assertOk()
        ->assertSee('2026-08-31 09:17')
        ->assertSee('Present');
});

test('session creation notifications use different content for immediate and deferred modes', function () {
    [$teacher, $student, $subject] = confirmationFixture();
    $immediate = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'confirmation_mode' => ConfirmationMode::Immediate,
        'verification_status' => VerificationStatus::Verified,
    ]);
    $deferred = LectureSession::factory()->create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'confirmation_mode' => ConfirmationMode::Deferred,
        'verification_status' => VerificationStatus::Pending,
    ]);
    $notifier = app(SessionLifecycleNotifier::class);

    $notifier->sessionScheduled($immediate);
    $notifier->sessionScheduled($deferred);

    $immediateNotification = SystemNotification::query()
        ->where('lecture_session_id', $immediate->id)
        ->where('user_id', $student->user_id)
        ->firstOrFail();
    $deferredNotification = SystemNotification::query()
        ->where('lecture_session_id', $deferred->id)
        ->where('user_id', $student->user_id)
        ->firstOrFail();

    expect($immediateNotification->type)->toBe(NotificationType::SessionScheduled)
        ->and($immediateNotification->title)->toBe('New session scheduled')
        ->and($immediateNotification->message)->toContain('A new session has been scheduled.')
        ->and($deferredNotification->type)->toBe(NotificationType::SessionScheduled)
        ->and($deferredNotification->title)->toBe('Session awaiting confirmation')
        ->and($deferredNotification->message)->toContain('awaiting teacher confirmation.')
        ->and($immediateNotification->message)->not->toBe($deferredNotification->message);
});