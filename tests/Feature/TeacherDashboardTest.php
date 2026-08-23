<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// ============================================
// Authentication Tests
// ============================================

test('unauthenticated user cannot access teacher dashboard', function () {
    $response = $this->get('/teacher/dashboard');

    $response->assertRedirect('/login');
});

test('student cannot access teacher dashboard', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($student)->get('/teacher/dashboard');

    $response->assertForbidden();
});

test('admin cannot access teacher dashboard', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($admin)->get('/teacher/dashboard');

    $response->assertForbidden();
});

test('authenticated teacher can access dashboard', function () {
    $teacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->get('/teacher/dashboard');

    $response->assertOk();
    $response->assertViewHas('teacher');
});

// ============================================
// Teacher Dashboard Tests
// ============================================

test('teacher dashboard displays profile information', function () {
    $teacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->get('/teacher/dashboard');

    $response->assertOk();
    $response->assertSee($teacher->user->first_name);
    $response->assertSee($teacher->user->last_name);
    $response->assertSee($teacher->staff_number);
    $response->assertSee($teacher->faculty->name);
});

test('teacher dashboard displays subject count', function () {
    $teacher = Teacher::factory()->create();
    $subject1 = Subject::factory()->create();
    $subject2 = Subject::factory()->create();

    $teacher->subjects()->attach([$subject1->id, $subject2->id]);

    $response = $this->actingAs($teacher->user)->get('/teacher/dashboard');

    $response->assertOk();
    $response->assertViewHas('subjectCount', 2);
});

test('teacher dashboard displays upcoming session count', function () {
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);

    // Create upcoming sessions
    $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Room 101',
        'scheduled_at' => now()->addDays(5),
    ]);

    $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Room 102',
        'scheduled_at' => now()->addDays(10),
    ]);

    // Create past session (should not count)
    $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Room 103',
        'scheduled_at' => now()->subDays(1),
    ]);

    $response = $this->actingAs($teacher->user)->get('/teacher/dashboard');

    $response->assertOk();
    $response->assertViewHas('upcomingSessionCount', 2);
});

test('teacher dashboard links approval summary to sessions and counts pending verification', function () {
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create();
    $teacher->subjects()->attach($subject->id);
    $subject->lectureSessions()->createMany([
        ['teacher_id' => $teacher->id, 'venue' => 'Room 101', 'scheduled_at' => now()->addDay(), 'verification_status' => VerificationStatus::Pending],
        ['teacher_id' => $teacher->id, 'venue' => 'Room 102', 'scheduled_at' => now()->addDays(2), 'verification_status' => VerificationStatus::Verified],
    ]);

    $this->actingAs($teacher->user)->get('/teacher/dashboard')
        ->assertOk()
        ->assertViewHas('pendingVerificationCount', 1)
        ->assertSee('Sessions needing approval')
        ->assertSee(route('teacher.sessions.index'), false)
        ->assertDontSee('View My Subjects');
});

test('teacher dashboard subject summary links to my subjects and shows subject names', function () {
    $teacher = Teacher::factory()->create();
    $subject1 = Subject::factory()->create(['name' => 'Mathematics 101']);
    $subject2 = Subject::factory()->create(['name' => 'Physics 202']);
    $teacher->subjects()->attach([$subject1->id, $subject2->id]);

    $this->actingAs($teacher->user)->get('/teacher/dashboard')
        ->assertOk()
        ->assertSee(route('teacher.subjects'), false)
        ->assertSee('Mathematics 101')
        ->assertSee('Physics 202');
});

test('teacher sessions page groups sessions into confirmation, confirmed upcoming, and completed sections', function () {
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create(['name' => 'Biology 301']);
    $teacher->subjects()->attach($subject->id);

    $needsConfirmation = $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Lab 1',
        'scheduled_at' => now()->addDay(),
        'confirmation_mode' => 'deferred',
        'verification_status' => 'pending',
        'session_status' => 'scheduled',
    ]);

    $upcomingConfirmed = $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Lab 2',
        'scheduled_at' => now()->addDays(3),
        'confirmation_mode' => 'immediate',
        'verification_status' => 'verified',
        'session_status' => 'scheduled',
    ]);

    $completed = $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Lab 3',
        'scheduled_at' => now()->subDay(),
        'confirmation_mode' => 'immediate',
        'verification_status' => 'verified',
        'session_status' => 'completed',
    ]);

    $cancelled = $subject->lectureSessions()->create([
        'teacher_id' => $teacher->id,
        'venue' => 'Lab 4',
        'scheduled_at' => now()->subDays(2),
        'confirmation_mode' => 'immediate',
        'verification_status' => 'cancelled',
        'session_status' => 'cancelled',
    ]);

    $this->actingAs($teacher->user)->get('/teacher/sessions')
        ->assertOk()
        ->assertSee('Needs Confirmation')
        ->assertSee('Upcoming (Confirmed)')
        ->assertSee('Completed')
        ->assertSee('Confirm')
        ->assertSee(route('teacher.sessions.confirm', $needsConfirmation), false)
        ->assertSee($needsConfirmation->subject->name)
        ->assertSee($upcomingConfirmed->subject->name)
        ->assertSee($completed->subject->name)
        ->assertSee('Cancelled');
});

// ============================================
// Subjects List Tests
// ============================================

test('unauthenticated user cannot access teacher subjects', function () {
    $response = $this->get('/teacher/subjects');

    $response->assertRedirect('/login');
});

test('student cannot access teacher subjects', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($student)->get('/teacher/subjects');

    $response->assertForbidden();
});

test('authenticated teacher can access their subjects list', function () {
    $teacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->get('/teacher/subjects');

    $response->assertOk();
    $response->assertViewHas('subjects');
});

test('teacher sees only their assigned subjects', function () {
    $teacher1 = Teacher::factory()->create();
    $teacher2 = Teacher::factory()->create();

    $subject1 = Subject::factory()->create();
    $subject2 = Subject::factory()->create();
    $subject3 = Subject::factory()->create();

    $teacher1->subjects()->attach([$subject1->id, $subject2->id]);
    $teacher2->subjects()->attach($subject3->id);

    $response = $this->actingAs($teacher1->user)->get('/teacher/subjects');

    $response->assertOk();
    $response->assertSee($subject1->name);
    $response->assertSee($subject2->name);
    $response->assertDontSee($subject3->name);
});

test('teacher subjects list shows subject details', function () {
    $teacher = Teacher::factory()->create();
    $subject = Subject::factory()->create([
        'name' => 'Mathematics 101',
        'code' => 'MATH101',
    ]);

    $teacher->subjects()->attach($subject->id);

    $response = $this->actingAs($teacher->user)->get('/teacher/subjects');

    $response->assertOk();
    $response->assertSee('Mathematics 101');
    $response->assertSee('MATH101');
    $response->assertSee($subject->course->name);
    $response->assertSee($subject->course->faculty->name);
    $response->assertSee('table-responsive', false);
    $response->assertDontSee('New Session');
    $response->assertDontSee(route('teacher.subjects.sessions.create', $subject), false);
    $response->assertDontSee('Create Session');
});

test('teacher subjects list shows empty message when no subjects assigned', function () {
    $teacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->get('/teacher/subjects');

    $response->assertOk();
    $response->assertSee('not currently assigned to any subjects');
});

// ============================================
// IDOR Prevention Tests
// ============================================

test('teacher cannot view another teachers profile by accessing dashboard of another user', function () {
    $teacher1 = Teacher::factory()->create();
    $teacher2 = Teacher::factory()->create();

    // Teacher 1 is logged in, but their dashboard should only show their own info
    $response = $this->actingAs($teacher1->user)->get('/teacher/dashboard');

    $response->assertOk();
    // Should see teacher1's info
    $response->assertSee($teacher1->user->first_name);
    // Should NOT see teacher2's info (dashboard only shows authenticated user's info)
    $response->assertDontSee($teacher2->user->first_name);
});

test('teacher A cannot see subjects assigned only to teacher B', function () {
    $teacher1 = Teacher::factory()->create();
    $teacher2 = Teacher::factory()->create();

    $subject_for_teacher1 = Subject::factory()->create(['name' => 'Subject A1']);
    $subject_for_teacher2 = Subject::factory()->create(['name' => 'Subject B1']);

    $teacher1->subjects()->attach($subject_for_teacher1->id);
    $teacher2->subjects()->attach($subject_for_teacher2->id);

    $response = $this->actingAs($teacher1->user)->get('/teacher/subjects');

    $response->assertOk();
    $response->assertSee('Subject A1');
    $response->assertDontSee('Subject B1');
});

test('navigation links work correctly', function () {
    $teacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->get('/teacher/dashboard');
    $response->assertSee(route('teacher.subjects'));

    $response = $this->actingAs($teacher->user)->get('/teacher/subjects');
    $response->assertSee(route('teacher.dashboard'));
});
