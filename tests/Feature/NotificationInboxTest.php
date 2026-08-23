<?php

use App\Enums\NotificationType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createNotificationUser(UserRole $role): User
{
    return User::factory()->create([
        'role' => $role,
        'status' => UserStatus::Active,
    ]);
}

function createUserNotification(User $user, bool $isRead = false, string $title = 'Notice'): SystemNotification
{
    return SystemNotification::factory()->create([
        'user_id' => $user->id,
        'title' => $title,
        'is_read' => $isRead,
        'type' => NotificationType::AccountNotice,
    ]);
}

test('admin teacher and student can access their notification inboxes', function (UserRole $role) {
    $user = createNotificationUser($role);
    createUserNotification($user, false, $role->value.' notification');

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee($role->value.' notification');
})->with([UserRole::Admin, UserRole::Teacher, UserRole::Student]);

test('unauthenticated users cannot access the notification inbox', function () {
    $this->get(route('notifications.index'))->assertRedirect('/login');
});

test('inactive users cannot access notification routes', function () {
    $user = User::factory()->create(['role' => UserRole::Student, 'status' => UserStatus::Inactive]);

    $this->actingAs($user)->get(route('notifications.index'))->assertRedirect('/login');
});

test('user sees only their own notifications', function () {
    $user = createNotificationUser(UserRole::Student);
    $otherUser = createNotificationUser(UserRole::Student);
    createUserNotification($user, false, 'Own notification');
    createUserNotification($otherUser, false, 'Other notification');

    $this->actingAs($user)
        ->get(route('notifications.index', ['user_id' => $otherUser->id]))
        ->assertOk()
        ->assertSee('Own notification')
        ->assertDontSee('Other notification');
});

test('user can mark their own notification as read idempotently', function () {
    $user = createNotificationUser(UserRole::Student);
    $notification = createUserNotification($user);

    $this->actingAs($user)
        ->patch(route('notifications.read', $notification))
        ->assertRedirect(route('notifications.index'));

    expect($notification->fresh()->is_read)->toBeTrue();

    $this->actingAs($user)
        ->patch(route('notifications.read', $notification))
        ->assertRedirect(route('notifications.index'));
});

test('user cannot mark another users notification as read', function () {
    $user = createNotificationUser(UserRole::Student);
    $otherUser = createNotificationUser(UserRole::Teacher);
    $notification = createUserNotification($otherUser);

    $this->actingAs($user)
        ->patch(route('notifications.read', $notification))
        ->assertForbidden();

    expect($notification->fresh()->is_read)->toBeFalse();
});

test('user can delete their own notification', function () {
    $user = createNotificationUser(UserRole::Student);
    $notification = createUserNotification($user);

    $this->actingAs($user)
        ->delete(route('notifications.destroy', $notification))
        ->assertRedirect(route('notifications.index'));

    $this->assertDatabaseMissing('system_notifications', ['id' => $notification->id]);
});

test('user cannot delete another users notification', function () {
    $user = createNotificationUser(UserRole::Student);
    $otherUser = createNotificationUser(UserRole::Teacher);
    $notification = createUserNotification($otherUser);

    $this->actingAs($user)
        ->delete(route('notifications.destroy', $notification))
        ->assertForbidden();

    $this->assertDatabaseHas('system_notifications', ['id' => $notification->id]);
});

test('admin deletion behavior follows the existing policy', function () {
    $admin = createNotificationUser(UserRole::Admin);
    $otherUser = createNotificationUser(UserRole::Student);
    $notification = createUserNotification($otherUser);

    $this->actingAs($admin)
        ->delete(route('notifications.destroy', $notification))
        ->assertRedirect(route('notifications.index'));

    $this->assertDatabaseMissing('system_notifications', ['id' => $notification->id]);
});

test('empty notification inbox displays an empty state', function () {
    $user = createNotificationUser(UserRole::Student);

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('No notifications available.');
});

test('notification inbox displays unread state and count without attendance changes', function () {
    $user = createNotificationUser(UserRole::Teacher);
    $notification = createUserNotification($user, false, 'Unread notice');

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Unread notice')
        ->assertSee('1 unread');

    expect($notification->fresh()->is_read)->toBeFalse();
});
