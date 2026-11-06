<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset link response is identical for registered and unregistered addresses', function () {
    Notification::fake();

    $user = User::factory()->create();

    $registered = $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);
    $unregistered = $this->from(route('password.request'))->post(route('password.email'), ['email' => 'nobody@example.com']);

    foreach ([$registered, $unregistered] as $response) {
        $response
            ->assertStatus(302)
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', __('passwords.sent'))
            ->assertSessionHasNoErrors();
    }

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
        $response = $this->get(route('password.reset', $notification->token));

        $response->assertOk();

        return true;
    });
});

test('reset password email has no manage-notifications link — it is a transactional, unauthenticated email', function () {
    $user = User::factory()->create();

    $html = view('mail.password-reset', [
        'title' => 'Reset your password',
        'previewText' => 'Reset your password.',
        'user' => $user,
        'url' => 'https://example.com/reset',
    ])->render();

    expect($html)->not->toContain('Manage notifications');
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post(route('password.store'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => strongPassword(),
            'password_confirmation' => strongPassword(),
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});

test('password cannot be reset with invalid token', function () {
    $user = User::factory()->create();

    $response = $this->post(route('password.store'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => strongPassword(),
        'password_confirmation' => strongPassword(),
    ]);

    $response->assertSessionHasErrors('email');
});

test('reset link requests are throttled per IP', function () {
    for ($attempt = 0; $attempt < 6; $attempt++) {
        $this->post(route('password.email'), [
            'email' => "nobody{$attempt}@example.com",
        ])->assertRedirect();
    }

    $this->post(route('password.email'), [
        'email' => 'nobody-final@example.com',
    ])->assertStatus(429);
});
