<?php

declare(strict_types=1);

use App\Models\User;
use App\Mail\AccountSetupMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Password;

uses(RefreshDatabase::class);

function createResetToken(User $user): string
{
    /** @var \Illuminate\Auth\Passwords\PasswordBroker $broker */
    $broker = Password::broker();

    return $broker->createToken($user);
}

test('forgot password page is available and linked from login', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('password.request'), false);

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Email reset link')
        ->assertSee('name="email"', false);
});

test('registered email receives a password reset notification', function () {
    Mail::fake();
    $user = User::factory()->create(['email' => 'reset@example.com']);

    $response = $this->from(route('password.request'))->post(route('password.email'), [
        'email' => $user->email,
    ]);

    $response->assertRedirect(route('password.request'))
        ->assertSessionHas('status');
    Mail::assertQueued(AccountSetupMail::class, function (AccountSetupMail $mail) use ($user): bool {
        return $mail->user->is($user) && $mail->hasTo($user->email) && $mail->token !== '';
    });
    $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
});

test('unregistered email receives the same reset response without disclosure', function () {
    NotificationFacade::fake();

    $response = $this->from(route('password.request'))->post(route('password.email'), [
        'email' => 'unknown@example.com',
    ]);

    $response->assertRedirect(route('password.request'))
        ->assertSessionHas('status')
        ->assertSessionDoesntHaveErrors();
    NotificationFacade::assertNothingSent();
});

test('forgot password keeps the generic confirmation when email delivery fails', function () {
    Log::spy();
    Password::shouldReceive('sendResetLink')->once()->andThrow(new RuntimeException('SMTP authentication failed.'));

    $response = $this->from(route('password.request'))->post(route('password.email'), [
        'email' => 'reset@example.com',
    ]);

    $response->assertRedirect(route('password.request'))
        ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.')
        ->assertSessionDoesntHaveErrors();
    Log::shouldHaveReceived('warning')->once();
});

test('valid token resets password and the new password can log in', function () {
    $user = User::factory()->student()->create([
        'email' => 'student-reset@example.com',
        'password' => 'old-password',
    ]);
    $token = createResetToken($user);

    $this->get(route('password.reset', ['token' => $token]).'?email='.urlencode($user->email))
        ->assertOk()
        ->assertSee('Confirm new password');

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status');

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

    $this->post(route('login'), [
        'email' => $user->email,
        'password' => 'new-password',
    ])->assertRedirect('/student/dashboard');
});

test('invalid token is rejected with an error', function () {
    $user = User::factory()->create(['email' => 'invalid-token@example.com']);

    $this->post(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect()
        ->assertSessionHasErrors('email');
});

test('expired token is rejected with an error', function () {
    $user = User::factory()->create(['email' => 'expired-token@example.com']);
    $token = createResetToken($user);

    DB::table('password_reset_tokens')
        ->where('email', $user->email)
        ->update(['created_at' => Carbon::now()->subMinutes(61)]);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertRedirect()
        ->assertSessionHasErrors('email');
});
