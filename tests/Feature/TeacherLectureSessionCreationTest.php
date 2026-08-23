<?php

use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTeacherWithAssignedSubject(): array
{
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    return [$teacher, $subject];
}

test('teacher can create a lecture session for an assigned subject', function () {
    [$teacher, $subject] = createTeacherWithAssignedSubject();

    $response = $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 204',
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'confirmation_mode' => 'immediate',
    ]);

    $response->assertRedirect(route('teacher.dashboard'));
    $this->assertDatabaseHas('lecture_sessions', [
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'venue' => 'Room 204',
        'session_status' => SessionStatus::Scheduled->value,
        'verification_status' => VerificationStatus::Verified->value,
    ]);
});

test('session create page presents simple venue and time fields with guidance', function () {
    [$teacher, $subject] = createTeacherWithAssignedSubject();

    $this->actingAs($teacher->user)
        ->get(route('teacher.subjects.sessions.create', $subject))
        ->assertOk()
        ->assertSee('Create Lecture Session')
        ->assertSee('Choose where and when this lecture takes place.')
        ->assertSee('id="venue"', false)
        ->assertSee('id="scheduled_at"', false)
        ->assertSee('Use a room, hall, or online meeting location.')
        ->assertSee('It cannot be in the past.');
});

test('teacher cannot create a lecture session for a subject assigned to another teacher', function () {
    $teacher = Teacher::factory()->create();
    $otherTeacher = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $otherTeacher->subjects()->attach($subject->id);

    $response = $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 303',
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'confirmation_mode' => 'immediate',
    ]);

    $response->assertForbidden();
});

test('teacher_id is always derived from the authenticated user', function () {
    [$teacher, $subject] = createTeacherWithAssignedSubject();
    $otherTeacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), [
        'teacher_id' => $otherTeacher->id,
        'venue' => 'Room 505',
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'confirmation_mode' => 'immediate',
    ]);

    $response->assertRedirect(route('teacher.dashboard'));
    $this->assertDatabaseHas('lecture_sessions', [
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'venue' => 'Room 505',
    ]);
    $this->assertDatabaseMissing('lecture_sessions', [
        'subject_id' => $subject->id,
        'teacher_id' => $otherTeacher->id,
    ]);
});

test('teacher cannot schedule a lecture session in the past', function () {
    [$teacher, $subject] = createTeacherWithAssignedSubject();

    $response = $this->actingAs($teacher->user)->from(route('teacher.subjects.sessions.create', $subject))->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => 'Room 302',
        'scheduled_at' => now()->subDay()->format('Y-m-d H:i:s'),
    ]);

    $response->assertSessionHasErrors('scheduled_at');
    $this->assertDatabaseCount('lecture_sessions', 0);
});

test('duplicate lecture sessions remain allowed', function () {
    [$teacher, $subject] = createTeacherWithAssignedSubject();
    $payload = [
        'venue' => 'Room 404',
        'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
        'confirmation_mode' => 'immediate',
    ];

    $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), $payload)->assertRedirect(route('teacher.dashboard'));
    $this->actingAs($teacher->user)->post(route('teacher.subjects.sessions.store', $subject), $payload)->assertRedirect(route('teacher.dashboard'));

    $this->assertDatabaseCount('lecture_sessions', 2);
});

test('venue and scheduled_at are required', function () {
    [$teacher, $subject] = createTeacherWithAssignedSubject();

    $response = $this->actingAs($teacher->user)->from(route('teacher.subjects.sessions.create', $subject))->post(route('teacher.subjects.sessions.store', $subject), [
        'venue' => '',
        'scheduled_at' => '',
        'confirmation_mode' => '',
    ]);

    $response->assertSessionHasErrors(['venue', 'scheduled_at']);
});
