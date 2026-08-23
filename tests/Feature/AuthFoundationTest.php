<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('login page is available', function () {
    $response = $this->get('/login');

    $response->assertOk();
});

test('active admin can log in and is redirected to the admin dashboard', function () {
    $user = User::factory()->create([
        'email' => 'admin@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/admin/dashboard');
    $this->assertAuthenticatedAs($user);
});

test('active teacher can log in and is redirected to the teacher dashboard', function () {
    $user = User::factory()->create([
        'email' => 'teacher@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Teacher->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/teacher/dashboard');
    $this->assertAuthenticatedAs($user);
});

test('active student can log in and is redirected to the student dashboard placeholder', function () {
    $user = User::factory()->create([
        'email' => 'student@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/student/dashboard');
    $this->assertAuthenticatedAs($user);
});

test('inactive user cannot authenticate', function () {
    $user = User::factory()->create([
        'email' => 'inactive@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Student->value,
        'status' => UserStatus::Inactive->value,
    ]);

    $response = $this->from('/login')->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('unauthenticated user cannot access a protected authenticated route', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
});

test('authenticated active student is redirected from the generic dashboard and maintains session', function () {
    $user = User::factory()->create([
        'email' => 'session@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/student/dashboard')
        ->assertDontSee('Authenticated and active user access confirmed.');

    $this->assertAuthenticatedAs($user);
});

test('authenticated active admin is redirected from the generic dashboard', function () {
    $user = User::factory()->admin()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/admin/dashboard')
        ->assertDontSee('Authenticated and active user access confirmed.')
        ->assertSessionMissing('errors');
});

test('authenticated active teacher is redirected from the generic dashboard', function () {
    $user = User::factory()->teacher()->create();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect('/teacher/dashboard')
        ->assertDontSee('Authenticated and active user access confirmed.')
        ->assertSessionMissing('errors');
});

test('logout works for authenticated user', function () {
    $user = User::factory()->create([
        'email' => 'logout@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user)
        ->post('/logout')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('inactive authenticated user is logged out and session invalidated when accessing a protected route', function () {
    $user = User::factory()->create([
        'email' => 'inactive-session@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user);

    $user->update(['status' => UserStatus::Inactive->value]);

    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
    $this->assertGuest();
    $this->assertNull($this->app['session']->get('login_web_59ba36addc2b2f2d2c3e5d3c5f8f036a'));
});

test('successful login regenerates the session id', function () {
    $user = User::factory()->create([
        'email' => 'session-regeneration@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $beforeSessionId = $this->app['session']->getId();

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/admin/dashboard');
    $this->assertNotSame($beforeSessionId, $this->app['session']->getId());
    $this->assertAuthenticatedAs($user);
});

test('logout invalidates the session and regenerates the csrf token', function () {
    $user = User::factory()->create([
        'email' => 'logout-security@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Teacher->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user);

    $sessionTokenBefore = $this->app['session']->token();

    $response = $this->post('/logout');

    $response->assertRedirect('/login');
    $this->assertGuest();
    $this->assertNotSame($sessionTokenBefore, $this->app['session']->token());
});

test('remember me persists the user token', function () {
    $user = User::factory()->create([
        'email' => 'remembered@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
        'remember' => '1',
    ]);

    $response->assertRedirect('/admin/dashboard');
    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('login without remember me does not persist a remember token', function () {
    $user = User::factory()->create([
        'email' => 'not-remembered@example.com',
        'password' => Hash::make('password123'),
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->post('/login', [
        'email' => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect('/admin/dashboard');
    expect($user->fresh()->remember_token)->toBeNull();
});
