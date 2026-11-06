<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\Security\BotGuard;

beforeEach(function (): void {
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.public_registration', true);
    config()->set('trypost.security.bot_guard', true);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function guardedRegistration(array $overrides = []): array
{
    return array_merge([
        'terms' => '1',
        'name' => 'Bot Test',
        'email' => 'bot-test@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
        'locale' => 'en',
    ], $overrides);
}

test('registration is rejected when the honeypot field is filled', function () {
    $this->post(route('register.store'), guardedRegistration([
        BotGuard::HoneypotField => 'https://spam.example',
        BotGuard::TokenField => BotGuard::token(),
    ]))->assertSessionHasErrors(BotGuard::TokenField);

    $this->assertGuest();
    expect(User::query()->where('email', 'bot-test@example.com')->exists())->toBeFalse();
});

test('registration is rejected when submitted faster than the minimum fill time', function () {
    $this->post(route('register.store'), guardedRegistration([
        BotGuard::TokenField => BotGuard::token(),
    ]))->assertSessionHasErrors(BotGuard::TokenField);

    $this->assertGuest();
});

test('registration is rejected without the signed token', function () {
    $this->post(route('register.store'), guardedRegistration())
        ->assertSessionHasErrors(BotGuard::TokenField);

    $this->assertGuest();
});

test('registration passes with a token older than the minimum', function () {
    $token = BotGuard::token();
    $this->travel(5)->seconds();

    $this->post(route('register.store'), guardedRegistration([
        BotGuard::TokenField => $token,
    ]))->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});
