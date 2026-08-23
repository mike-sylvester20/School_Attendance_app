<?php

use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createAssignedSessionForTeacher(?Teacher $teacher = null, ?Subject $subject = null): array
{
    $teacher ??= Teacher::factory()->create();
    $subject ??= Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Scheduled,
        'scanning_started_at' => null,
        'scanning_ended_at' => null,
    ]);

    return [$teacher, $subject, $session];
}

test('teacher can start a scheduled session', function () {
    [$teacher, $subject, $session] = createAssignedSessionForTeacher();

    $response = $this->actingAs($teacher->user)->post(route('teacher.sessions.start-scanning', $session));

    $response->assertRedirect();
    $this->assertDatabaseHas('lecture_sessions', [
        'id' => $session->id,
        'session_status' => SessionStatus::ScanningActive->value,
    ]);
    $this->assertNotNull($session->fresh()->scanning_started_at);
});

test('teacher can cancel a scheduled session', function () {
    [$teacher, $subject, $session] = createAssignedSessionForTeacher();

    $response = $this->actingAs($teacher->user)->post(route('teacher.sessions.cancel', $session));

    $response->assertRedirect();
    $this->assertDatabaseHas('lecture_sessions', [
        'id' => $session->id,
        'session_status' => SessionStatus::Cancelled->value,
    ]);
    $this->assertNotNull($session->fresh()->scanning_ended_at);
});

test('teacher can complete an active session', function () {
    [$teacher, $subject, $session] = createAssignedSessionForTeacher();
    $session->update([
        'session_status' => SessionStatus::ScanningActive,
        'scanning_started_at' => now()->subMinutes(5),
    ]);

    $response = $this->actingAs($teacher->user)->post(route('teacher.sessions.complete', $session));

    $response->assertRedirect();
    $this->assertDatabaseHas('lecture_sessions', [
        'id' => $session->id,
        'session_status' => SessionStatus::Completed->value,
    ]);
    $this->assertNotNull($session->fresh()->scanning_ended_at);
});

test('forbidden transitions are rejected', function () {
    [$teacher, $subject, $session] = createAssignedSessionForTeacher();
    $session->update([
        'session_status' => SessionStatus::Completed,
        'scanning_ended_at' => now(),
    ]);

    $response = $this->actingAs($teacher->user)->post(route('teacher.sessions.start-scanning', $session));
    $response->assertForbidden();

    $response = $this->actingAs($teacher->user)->post(route('teacher.sessions.cancel', $session));
    $response->assertForbidden();

    $session->update(['session_status' => SessionStatus::ScanningActive, 'scanning_started_at' => now()->subMinutes(5)]);
    $response = $this->actingAs($teacher->user)->post(route('teacher.sessions.cancel', $session));
    $response->assertForbidden();
});

test('teacher cannot manipulate another teachers session', function () {
    $teacherA = Teacher::factory()->create();
    $teacherB = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $teacherB->subjects()->attach($subject->id);

    $session = LectureSession::factory()->create([
        'teacher_id' => $teacherB->id,
        'subject_id' => $subject->id,
        'session_status' => SessionStatus::Scheduled,
    ]);

    $response = $this->actingAs($teacherA->user)->post(route('teacher.sessions.start-scanning', $session));

    $response->assertForbidden();
});

test('non teachers cannot access lifecycle routes', function () {
    $student = 
        \App\Models\User::factory()->create([
            'role' => UserRole::Student->value,
            'status' => UserStatus::Active->value,
        ]);

    [$teacher, $subject, $session] = createAssignedSessionForTeacher();

    $response = $this->actingAs($student)->post(route('teacher.sessions.start-scanning', $session));
    $response->assertForbidden();
});
