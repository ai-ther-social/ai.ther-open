<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('sends verification notification', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->from(route('verification.notice'))
        ->post(route('verification.send'))
        ->assertRedirect(route('verification.notice'));

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('does not send verification notification if email is verified', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertRedirect(route('app.calendar', absolute: false));

    Notification::assertNothingSent();
});

test('verification email uses the users preferred locale and ai ther branding', function (): void {
    $user = User::factory()->unverified()->create(['locale' => 'pt-BR']);
    $notification = new VerifyEmail;

    $message = $notification->toMail($user);

    expect($message->subject)->toBe('Verifique seu endereço de e-mail')
        ->and($message->view)->toBe('mail.email-verification')
        ->and($message->viewData['locale'])->toBe('pt-BR');

    $html = view($message->view, $message->viewData)->render();

    expect($html)->toContain('Confirme seu lugar no ai.ther')
        ->and($html)->toContain('#F1C7D8')
        ->and($html)->not->toContain('Manage notifications');
});
