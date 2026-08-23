<?php

use App\Enums\AttendanceStatus;
use App\Enums\NotificationType;
use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\AttendanceWarningMail;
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
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

function createLifecycleStudent(UserStatus $status = UserStatus::Active): Student
{
    $user = User::factory()->create(['role' => UserRole::Student, 'status' => $status]);

    return Student::factory()->create(['user_id' => $user->id, 'course_id' => 1]);
}

function createLifecycleSubject(): Subject
{
    return Subject::factory()->create(['course_id' => 1, 'name' => 'Algorithms']);
}

function createLifecycleSession(): array
{
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['course_id' => 1, 'name' => 'Algorithms']);
    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'venue' => 'Room 101',
        'scheduled_at' => '2026-08-20 09:00:00',
        'session_status' => SessionStatus::Scheduled,
    ]);

    return [$teacher, $subject, $session];
}

test('session creation notifies exactly active enrolled students and excludes teacher', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $inactive = createLifecycleStudent(UserStatus::Inactive);
    $inactive->subjects()->attach($subject->id);
    $other = createLifecycleStudent();

    app(SessionLifecycleNotifier::class)->sessionScheduled($session);

    $notifications = SystemNotification::query()->where('lecture_session_id', $session->id)->get();
    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->user_id)->toBe($student->user_id)
        ->and($notifications->first()->sender_id)->toBe($teacher->user_id)
        ->and($notifications->first()->type)->toBe(NotificationType::SessionScheduled)
        ->and($notifications->first()->announcement_id)->toBeNull()
        ->and($inactive->user_id)->not->toBe($notifications->first()->user_id)
        ->and($other->user_id)->not->toBe($notifications->first()->user_id);
});

test('creating a lecture session through the teacher route delivers a scheduled notification', function () {
    $teacher = Teacher::factory()->create();
    $subject = createLifecycleSubject();
    $teacher->subjects()->attach($subject->id);
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    $response = $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 101',
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i'),
        'confirmation_mode' => 'immediate',
    ]);

    $response->assertRedirect();
    $session = LectureSession::query()->latest('id')->first();
    expect(SystemNotification::query()
        ->where('lecture_session_id', $session->id)
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::SessionScheduled->value)
        ->exists())->toBeTrue();
});

test('session completion notifies the same active enrolled recipients', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $session->update(['session_status' => SessionStatus::ScanningActive]);

    app(SessionLifecycleNotifier::class)->sessionCompleted($session);

    $notification = SystemNotification::query()->where('lecture_session_id', $session->id)->first();
    expect($notification?->user_id)->toBe($student->user_id)
        ->and($notification?->sender_id)->toBe($teacher->user_id)
        ->and($notification?->type)->toBe(NotificationType::SessionCompleted);
});

test('completing a session through the teacher route delivers a completed notification', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $session->update(['session_status' => SessionStatus::ScanningActive]);

    $this->actingAs($teacher->user)
        ->post(route('teacher.sessions.complete', $session))
        ->assertRedirect();

    expect(SystemNotification::query()
        ->where('lecture_session_id', $session->id)
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::SessionCompleted->value)
        ->exists())->toBeTrue();
});

test('created and completed events produce separate notifications', function () {
    [, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $notifier = app(SessionLifecycleNotifier::class);

    $notifier->sessionScheduled($session);
    $notifier->sessionCompleted($session);

    expect(SystemNotification::query()->where('lecture_session_id', $session->id)->where('user_id', $student->user_id)->count())->toBe(2)
        ->and(SystemNotification::query()->where('lecture_session_id', $session->id)->where('type', NotificationType::SessionScheduled->value)->count())->toBe(1)
        ->and(SystemNotification::query()->where('lecture_session_id', $session->id)->where('type', NotificationType::SessionCompleted->value)->count())->toBe(1);
});

test('repeating one lifecycle event is blocked by the database uniqueness constraint', function () {
    [, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $notifier = app(SessionLifecycleNotifier::class);

    $notifier->sessionScheduled($session);
    $notifier->sessionScheduled($session);

    expect(SystemNotification::query()->where('lecture_session_id', $session->id)->where('user_id', $student->user_id)->where('type', NotificationType::SessionScheduled->value)->count())->toBe(1);
});

test('editing or completing through invalid lifecycle transition does not create extra event notifications', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $session->update(['session_status' => SessionStatus::Completed]);

    $this->actingAs($teacher->user)->post(route('teacher.sessions.complete', $session))->assertForbidden();
    expect(SystemNotification::query()->where('lecture_session_id', $session->id)->count())->toBe(0);
});

test('session lifecycle notifications do not create announcement notifications', function () {
    [, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    app(SessionLifecycleNotifier::class)->sessionScheduled($session);

    expect(SystemNotification::query()->where('lecture_session_id', $session->id)->whereNotNull('announcement_id')->count())->toBe(0);
});

test('absence warnings are sent once when a student reaches the first warning threshold', function () {

    test('numeric subject names do not collide with attendance warning thresholds', function () {
        [$teacher, $subject, $session] = createLifecycleSession();
        $subject->update(['name' => 'CS 201']);
        $student = createLifecycleStudent();
        $student->subjects()->attach($subject->id);

        foreach (range(1, 3) as $index) {
            AttendanceLog::query()->create([
                'lecture_session_id' => LectureSession::factory()->create([
                    'subject_id' => $subject->id,
                    'teacher_id' => $teacher->id,
                    'session_status' => SessionStatus::Completed,
                ])->id,
                'student_id' => $student->id,
                'status' => AttendanceStatus::Absent,
                'scanned_at' => now()->subDays($index),
            ]);
        }

        $notifier = app(SessionLifecycleNotifier::class);
        $notifier->sendAttendanceWarningsForSubject($session);
        $notifier->sendAttendanceWarningsForSubject($session);

        expect(SystemNotification::query()
            ->where('user_id', $student->user_id)
            ->where('type', NotificationType::AttendanceWarning->value)
            ->count())->toBe(1)
            ->and(SystemNotification::query()
                ->where('user_id', $student->user_id)
                ->where('type', NotificationType::AttendanceWarning->value)
                ->value('attendance_warning_threshold'))->toBe(3);
    });
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    foreach (range(1, 3) as $index) {
        AttendanceLog::query()->create([
            'lecture_session_id' => LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'session_status' => SessionStatus::Completed,
            ])->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'scanned_at' => now()->subDays($index),
        ]);
    }

    app(SessionLifecycleNotifier::class)->sendAttendanceWarningsForSubject($session);

    $notifications = SystemNotification::query()
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::AttendanceWarning->value)
        ->get();

    expect($notifications)->toHaveCount(1)
        ->and($notifications->first()->message)->toContain($subject->name)
        ->and($notifications->first()->message)->toContain('3');
});

test('attendance warning emails are sent for each newly crossed threshold', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    Mail::fake();

    foreach (range(1, 5) as $index) {
        AttendanceLog::query()->create([
            'lecture_session_id' => LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'session_status' => SessionStatus::Completed,
            ])->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'scanned_at' => now()->subDays($index),
        ]);
    }

    app(SessionLifecycleNotifier::class)->sendAttendanceWarningsForSubject($session);

    Mail::assertQueued(AttendanceWarningMail::class, 2);
    Mail::assertQueued(AttendanceWarningMail::class, function (AttendanceWarningMail $mail) use ($student, $subject) {
        return $mail->hasTo($student->user->email)
            && $mail->subjectName === $subject->name
            && $mail->absenceCount === 3;
    });
    Mail::assertQueued(AttendanceWarningMail::class, function (AttendanceWarningMail $mail) use ($student, $subject) {
        return $mail->hasTo($student->user->email)
            && $mail->subjectName === $subject->name
            && $mail->absenceCount === 5;
    });
});

test('session completion still succeeds when warning email delivery fails', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);
    $session->update(['session_status' => SessionStatus::ScanningActive]);

    foreach (range(1, 3) as $index) {
        AttendanceLog::query()->create([
            'lecture_session_id' => LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'session_status' => SessionStatus::Completed,
            ])->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'scanned_at' => now()->subDays($index),
        ]);
    }

    Mail::fake();
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('mail failed'));

    $response = $this->actingAs($teacher->user)
        ->post(route('teacher.sessions.complete', $session));

    $response->assertRedirect(route('teacher.dashboard'));
    expect($session->fresh()->session_status)->toBe(SessionStatus::Completed);
});

test('absence warnings are not sent again for an already-notified threshold', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    foreach (range(1, 5) as $index) {
        AttendanceLog::query()->create([
            'lecture_session_id' => LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'session_status' => SessionStatus::Completed,
            ])->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'scanned_at' => now()->subDays($index),
        ]);
    }

    app(SessionLifecycleNotifier::class)->sendAttendanceWarningsForSubject($session);
    expect(SystemNotification::query()
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::AttendanceWarning->value)
        ->count())->toBe(2);

    app(SessionLifecycleNotifier::class)->sendAttendanceWarningsForSubject($session);

    expect(SystemNotification::query()
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::AttendanceWarning->value)
        ->count())->toBe(2);
});

test('absence warnings are sent for every newly crossed threshold in the same event', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    foreach (range(1, 6) as $index) {
        AttendanceLog::query()->create([
            'lecture_session_id' => LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'session_status' => SessionStatus::Completed,
            ])->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'scanned_at' => now()->subDays($index),
        ]);
    }

    app(SessionLifecycleNotifier::class)->sendAttendanceWarningsForSubject($session);

    $notifications = SystemNotification::query()
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::AttendanceWarning->value)
        ->orderBy('message')
        ->get();

    expect($notifications)->toHaveCount(2)
        ->and($notifications->pluck('message')->all())->toMatchArray([
            'Your absence count for '.$subject->name.' is 3.',
            'Your absence count for '.$subject->name.' is 5.',
        ]);
});

test('absence warnings are not sent below the threshold', function () {
    [$teacher, $subject, $session] = createLifecycleSession();
    $student = createLifecycleStudent();
    $student->subjects()->attach($subject->id);

    foreach (range(1, 2) as $index) {
        AttendanceLog::query()->create([
            'lecture_session_id' => LectureSession::factory()->create([
                'subject_id' => $subject->id,
                'teacher_id' => $teacher->id,
                'session_status' => SessionStatus::Completed,
            ])->id,
            'student_id' => $student->id,
            'status' => AttendanceStatus::Absent,
            'scanned_at' => now()->subDays($index),
        ]);
    }

    app(SessionLifecycleNotifier::class)->sendAttendanceWarningsForSubject($session);

    expect(SystemNotification::query()
        ->where('user_id', $student->user_id)
        ->where('type', NotificationType::AttendanceWarning->value)
        ->count())->toBe(0);
});
