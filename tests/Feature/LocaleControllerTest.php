<?php

declare(strict_types=1);

use App\Models\User;

beforeEach(function (): void {
    // These assertions compare English copy; pin the UI language instead of
    // depending on the shipped default.
    config(['languages.default' => 'en']);
});

test('guests can select an available interface locale', function (): void {
    $this->from(route('home'))
        ->post(route('locale.update'), ['locale' => 'pt-BR'])
        ->assertRedirect(route('home'))
        ->assertCookieNotExpired('locale');
});

test('selecting a locale replaces a legacy host-only cookie when cookies are shared across subdomains', function (): void {
    config()->set('session.domain', '.ai.ther.social');

    $response = $this->from('https://ai.ther.social/pricing')
        ->post('https://ai.ther.social/locale', ['locale' => 'en']);

    $localeCookies = collect($response->headers->getCookies())
        ->filter(fn ($cookie) => $cookie->getName() === 'locale');

    expect($localeCookies)->toHaveCount(2)
        ->and($localeCookies->first(fn ($cookie) => $cookie->getDomain() === null)?->getExpiresTime())
        ->toBeLessThan(time())
        ->and($localeCookies->first(fn ($cookie) => $cookie->getDomain() === '.ai.ther.social')?->getValue())
        ->toBe('en');
});

test('guests cannot select an unavailable interface locale', function (): void {
    $this->post(route('locale.update'), ['locale' => 'invalid'])
        ->assertSessionHasErrors('locale');
});

test('authenticated users persist their preferred email locale', function (): void {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->from(route('app.calendar'))
        ->post(route('locale.update'), ['locale' => 'es'])
        ->assertRedirect(route('app.calendar'));

    expect($user->fresh()->preferredLocale())->toBe('es');
});
