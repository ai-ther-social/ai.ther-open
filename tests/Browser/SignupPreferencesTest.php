<?php

declare(strict_types=1);

use App\Enums\User\Locale;
use App\Models\Account;
use App\Models\Invite;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Uri;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

beforeEach(function (): void {
    // The suite pins English copy; sign-up is about the shipped default, pt-BR.
    // The browser server boots its own app, so the override travels by env.
    putenv('DEFAULT_LOCALE=pt-BR');
    $_ENV['DEFAULT_LOCALE'] = $_SERVER['DEFAULT_LOCALE'] = 'pt-BR';
    config(['languages.default' => 'pt-BR']);
    config()->set('trypost.self_hosted', false);
    config()->set('trypost.google_auth_enabled', true);
    config()->set('trypost.github_auth_enabled', true);
});

test('the google and github buttons carry the detected preferences to the OAuth start', function () {
    $page = visit(route('login'))->withLocale('en-US')->withTimezone('Asia/Tokyo');
    waitFor($page, '@social-login-github');

    foreach (['@social-login-google', '@social-login-github'] as $button) {
        expect(Uri::of($page->attribute($button, 'href'))->query()->all())
            ->toMatchArray(['locale' => 'pt-BR', 'timezone' => 'Asia/Tokyo', 'week_starts_on' => 'sunday', 'time_format' => '12h']);
    }

    $page->assertNoJavaScriptErrors();
});

test('the google and github buttons carry pt-BR whatever the browser language', function (string $browserLocale) {
    $page = visit(route('register'))->withLocale($browserLocale);
    waitFor($page, '@social-login-github');

    foreach (['@social-login-google', '@social-login-github'] as $button) {
        expect(Uri::of($page->attribute($button, 'href'))->query()->get('locale'))->toBe('pt-BR');
    }

    $page->assertNoJavaScriptErrors();
})->with(['pt-BR', 'pt-PT', 'es-ES', 'en-US', 'sv-SE']);

test('with several browser languages the sign-up locale is still pt-BR', function (array $browserLanguages) {
    $page = visit(route('login'))->withLocale('en-US');
    waitFor($page, '@social-login-github');

    $languages = json_encode($browserLanguages);
    $page->script("Object.defineProperty(navigator, 'languages', { get: () => {$languages} })");
    $page->navigate(route('register'));
    waitFor($page, '@social-login-github');

    foreach (['@social-login-google', '@social-login-github'] as $button) {
        expect(Uri::of($page->attribute($button, 'href'))->query()->get('locale'))->toBe('pt-BR');
    }

    $page->assertNoJavaScriptErrors();
})->with([
    'English first, then Portuguese' => [['en-US', 'pt-BR']],
    'unsupported first, then Portuguese' => [['sv-SE', 'pt-BR']],
    'Spanish first, then Portuguese' => [['es-ES', 'pt-PT']],
    'none supported' => [['sv-SE', 'fi-FI']],
]);

test('a new person who starts on the login page signs up with google or github in pt-BR even from a Spanish browser', function (string $network, string $driver) {
    $page = visit(route('login'))->withLocale('es-ES');
    waitFor($page, "@social-login-{$network}");
    $href = $page->attribute("@social-login-{$network}", 'href');
    $page->assertNoJavaScriptErrors();

    $socialiteUser = new SocialiteUser;
    $socialiteUser->id = "{$network}-from-login";
    $socialiteUser->name = 'New Person';
    $socialiteUser->email = "{$network}-from-login@example.com";
    Socialite::shouldReceive('driver')->with($driver)->andReturn($socialite = Mockery::mock());
    $socialite->shouldReceive('redirect')->andReturn(redirect('/'));
    $socialite->shouldReceive('scopes')->andReturnSelf();
    $socialite->shouldReceive('user')->andReturn($socialiteUser);

    $this->get($href);
    $this->get(route("auth.{$network}.callback"))->assertRedirect(route('marketing.pricing', absolute: false));

    expect(User::query()->where('email', "{$network}-from-login@example.com")->sole()->locale)->toBe(Locale::PortugueseBrazil);
})->with([
    'google' => ['google', 'google-auth'],
    'github' => ['github', 'github'],
]);

test('the register page opened from an invite sends pt-BR with the invite whatever the browser language', function () {
    $account = Account::factory()->create();
    $owner = User::factory()->create(['account_id' => $account->id]);
    $account->update(['owner_id' => $owner->id]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id, 'user_id' => $owner->id]);
    $invite = Invite::factory()->create([
        'account_id' => $account->id,
        'invited_by' => $owner->id,
        'email' => 'invitee-browser@example.com',
        'workspaces' => [$workspace->id],
    ]);

    $page = visit(route('register', ['invite' => $invite->id, 'email' => 'invitee-browser@example.com']))->withLocale('en-US');
    waitFor($page, '@social-login-github');

    foreach (['@social-login-google', '@social-login-github'] as $button) {
        expect(Uri::of($page->attribute($button, 'href'))->query()->all())
            ->toMatchArray(['invite' => $invite->id, 'locale' => 'pt-BR']);
    }

    $page->assertNoJavaScriptErrors();
});
