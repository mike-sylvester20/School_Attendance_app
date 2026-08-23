<?php

use App\Enums\SessionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\LectureSession;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createTeacherSessionSet(): array
{
    $teacher = Teacher::factory()->create();
    $otherTeacher = Teacher::factory()->create();
    $subjectA = Subject::factory()->create();
    $subjectB = Subject::factory()->create();

    $teacher->subjects()->attach($subjectA->id);
    $otherTeacher->subjects()->attach($subjectB->id);

    $ownSession = LectureSession::factory()->create([
        'teacher_id' => $teacher->id,
        'subject_id' => $subjectA->id,
        'venue' => 'Room 101',
        'scheduled_at' => now()->addDay(),
        'session_status' => SessionStatus::Scheduled,
    ]);

    $otherSession = LectureSession::factory()->create([
        'teacher_id' => $otherTeacher->id,
        'subject_id' => $subjectB->id,
        'venue' => 'Room 202',
        'scheduled_at' => now()->addDays(2),
        'session_status' => SessionStatus::Scheduled,
    ]);

    return [$teacher, $ownSession, $otherSession];
}

test('teacher can view only their own sessions list', function () {
    [$teacher, $ownSession, $otherSession] = createTeacherSessionSet();

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions');

    $response->assertOk();
    $response->assertSee($ownSession->subject->name);
    $response->assertDontSee($otherSession->subject->name);
});

test('sessions list has one new-session entry, responsive table, dates, and statuses', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions');

    $response->assertOk()
        ->assertSee('New Session')
        ->assertSee('table-responsive', false)
        ->assertSee($ownSession->scheduled_at->format('Y-m-d H:i'))
        ->assertSee($ownSession->session_status->label())
        ->assertSee(route('teacher.subjects.sessions.create', $ownSession->subject), false)
        ->assertDontSee('>Course<', false);
    expect(substr_count($response->getContent(), 'New Session'))->toBe(1);
});

test('teacher can view their own session detail', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions/'.$ownSession->id);

    $response->assertOk();
    $response->assertSee($ownSession->venue);
    $response->assertSee($ownSession->subject->name);
    $response->assertSee($ownSession->course?->name ?? '');
});

test('teacher cannot view another teachers session detail', function () {
    [$teacher, , $otherSession] = createTeacherSessionSet();

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions/'.$otherSession->id);

    $response->assertForbidden();
});

test('non teacher cannot access session management routes', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($student)->get('/teacher/sessions')->assertForbidden();
    $this->actingAs($student)->get('/teacher/sessions/'.$ownSession->id)->assertForbidden();
});

test('scheduled sessions show start and cancel actions', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions/'.$ownSession->id);

    $response->assertOk();
    $response->assertSee('Session controls')
        ->assertSee('Start Scanning')
        ->assertSee('Cancel')
        ->assertSee('action="'.route('teacher.sessions.start-scanning', $ownSession).'"', false)
        ->assertSee('action="'.route('teacher.sessions.cancel', $ownSession).'"', false)
        ->assertDontSee('open="open"', false);
    $response->assertSee('data-confirmation-title="Cancel session"', false)
        ->assertSee('data-confirmation-message="Cancel this scheduled session?"', false)
        ->assertSee('data-confirmation-modal', false)
        ->assertSee('data-confirmation-confirm', false)
        ->assertSee('data-confirmation-cancel', false)
        ->assertDontSee('confirm(', false);
});

test('active sessions show complete action only', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();
    $ownSession->update([
        'session_status' => SessionStatus::ScanningActive,
        'scanning_started_at' => now()->subMinutes(10),
    ]);

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions/'.$ownSession->id);

    $response->assertOk();
    $response->assertSee(route('teacher.sessions.complete', $ownSession));
    $response->assertSee('data-confirmation-title="Complete session"', false)
        ->assertSee('data-confirmation-message="Complete this session and generate absences?"', false)
        ->assertDontSee('confirm(', false);
    $response->assertDontSee(route('teacher.sessions.start-scanning', $ownSession));
    $response->assertDontSee(route('teacher.sessions.cancel', $ownSession));
});

test('active sessions expose the attendance scanner', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();
    $ownSession->update([
        'session_status' => SessionStatus::ScanningActive,
        'scanning_started_at' => now()->subMinutes(10),
    ]);

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions/'.$ownSession->id);

    $response->assertOk();
    $response->assertSee('data-attendance-scanner', false);
    $response->assertSee(route('teacher.sessions.attendance.store', $ownSession), false);
});

test('scheduled sessions do not expose the attendance scanner', function () {
    [$teacher, $ownSession] = createTeacherSessionSet();

    $response = $this->actingAs($teacher->user)->get('/teacher/sessions/'.$ownSession->id);

    $response->assertOk();
    $response->assertDontSee('data-attendance-scanner', false);
});
