<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Course;
use App\Models\Faculty;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $faculty = Faculty::create(['id' => 1, 'name' => 'Default Faculty', 'code' => 'FAC001']);
    Course::create(['id' => 1, 'faculty_id' => $faculty->id, 'name' => 'Default Course', 'code' => 'CRS001']);
});

test('student shell contains role navigation, avatar context, and one logout action', function () {
    $user = User::factory()->create([
        'first_name' => 'Ada',
        'last_name' => 'Student',
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);
    Student::factory()->create(['user_id' => $user->id, 'course_id' => 1]);

    $response = $this->actingAs($user)->get(route('student.dashboard'));

    $response->assertOk()
        ->assertSee('AS')
        ->assertSee('href="#main-content"', false)
        ->assertSee('Skip to main content')
        ->assertSee('Profile &amp; Academic Information', false)
        ->assertSee('Attendance History')
        ->assertSee('Notifications')
        ->assertSee(route('student.dashboard'))
        ->assertSee(route('logout'));
    expect(substr_count($response->getContent(), 'action="'.route('logout').'"'))->toBe(1);
});

test('teacher shell contains teacher profile context and navigation', function () {
    $teacher = Teacher::factory()->create();

    $response = $this->actingAs($teacher->user)->get(route('teacher.dashboard'));

    $response->assertOk()
        ->assertSee(strtoupper(substr($teacher->user->first_name, 0, 1).substr($teacher->user->last_name, 0, 1)))
        ->assertSee('href="#main-content"', false)
        ->assertSee('My Subjects')
        ->assertSee('My Sessions')
        ->assertSee('Announcements')
        ->assertSee($teacher->faculty->name);
});

test('admin shell contains admin navigation and profile popup', function () {
    $admin = User::factory()->create([
        'first_name' => 'Admin',
        'last_name' => 'User',
        'role' => UserRole::Admin,
        'status' => UserStatus::Active,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.attendance.index'));

    $response->assertOk()
        ->assertSee('AU')
        ->assertSee('href="#main-content"', false)
        ->assertSee('Attendance Overview')
        ->assertSee('Faculties')
        ->assertSee('Announcements')
        ->assertSee('Log out');
});

test('sidebar marks the current page for each role and leaves other entries inactive', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $adminResponse = $this->actingAs($admin)->get(route('admin.attendance.index'));
    $adminResponse->assertSee('class="is-active" href="'.route('admin.attendance.index').'"', false)
        ->assertDontSee('class="is-active" href="'.route('admin.dashboard').'"', false);

    $teacher = Teacher::factory()->create();
    $teacherResponse = $this->actingAs($teacher->user)->get(route('teacher.subjects'));
    $teacherResponse->assertSee('class="is-active" href="'.route('teacher.subjects').'"', false)
        ->assertDontSee('class="is-active" href="'.route('teacher.dashboard').'"', false);

    $studentUser = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Active]);
    Student::factory()->create(['user_id' => $studentUser->id, 'course_id' => 1]);
    $studentResponse = $this->actingAs($studentUser)->get(route('student.attendance'));
    $studentResponse->assertSee('class="is-active" href="'.route('student.attendance').'"', false)
        ->assertDontSee('class="is-active" href="'.route('student.dashboard').'"', false);
});

test('logout works through the avatar popup route', function () {
    $user = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('shared flash component renders success feedback on multiple pages', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active]);
    $teacher = Teacher::factory()->create();

    $this->withSession(['success' => 'Shared success message'])
        ->actingAs($admin)
        ->get(route('admin.attendance.index'))
        ->assertSee('Shared success message');

    $this->withSession(['success' => 'Shared success message'])
        ->actingAs($teacher->user)
        ->get(route('teacher.dashboard'))
        ->assertSee('Shared success message');
});

test('login page renders a centered form with inline field error hooks', function () {
    $response = $this->get(route('login'));

    $response->assertOk()
        ->assertSee('Welcome back')
        ->assertSee('Forgot password?')
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="remember"', false)
        ->assertSee('form-control', false);
});

test('login validation still redirects with field errors', function () {
    $response = $this->from(route('login'))->post(route('login'), [
        'email' => 'not-an-email',
        'password' => '',
    ]);

    $response->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email', 'password']);
});

test('successful login keeps role redirect behavior', function () {
    $user = User::factory()->create([
        'email' => 'shell-login@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Student,
        'status' => UserStatus::Active,
    ]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'password123',
    ])->assertRedirect('/student/dashboard');
});
