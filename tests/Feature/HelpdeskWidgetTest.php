<?php

declare(strict_types=1);

use App\Enums\User\Locale;
use App\Models\Account;
use App\Models\AppSetting;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;
use App\Support\Helpdesk\HelpdeskSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

test('app setting stores, caches, updates, and forgets json values', function () {
    expect(AppSetting::getValue('missing_key', 'fallback'))->toBe('fallback');
    expect(Cache::has(AppSetting::cacheKey('missing_key')))->toBeTrue();

    $payload = ['enabled' => true, 'nested' => ['a' => 1, 'b' => 'two']];
    $setting = AppSetting::setValue('demo_feature', $payload);

    expect($setting->id)->toBeString()->not->toBeEmpty();
    expect(AppSetting::getValue('demo_feature'))->toEqual($payload);
    expect(Cache::has(AppSetting::cacheKey('demo_feature')))->toBeTrue();

    $updated = ['enabled' => false, 'nested' => ['a' => 2]];
    AppSetting::setValue('demo_feature', $updated);

    expect(AppSetting::getValue('demo_feature'))->toEqual($updated);

    AppSetting::forget('demo_feature');

    expect(AppSetting::query()->where('key', 'demo_feature')->exists())->toBeFalse();
    expect(AppSetting::getValue('demo_feature', 'gone'))->toBe('gone');
});

test('helpdesk settings defaults to disabled and safe public config', function () {
    $current = HelpdeskSettings::current();

    expect($current->enabled)->toBeFalse()
        ->and($current->provider)->toBe(HelpdeskSettings::PROVIDER_CRISP)
        ->and($current->isConfigured())->toBeFalse()
        ->and($current->isActive())->toBeFalse()
        ->and($current->rendersScript())->toBeFalse();

    expect(HelpdeskSettings::publicConfig())->toEqual([
        'enabled' => false,
        'provider' => null,
        'customUrl' => null,
        'hideDefaultLauncher' => false,
    ]);
});

test('helpdesk settings saves valid configurations for each provider', function (array $input, array $expected) {
    $saved = HelpdeskSettings::save($input);

    expect($saved->toArray())->toEqual($expected);
    expect(HelpdeskSettings::current()->toArray())->toEqual($expected);
    expect($saved->isActive())->toBeTrue();
})->with([
    'crisp' => [
        [
            'enabled' => true,
            'provider' => 'crisp',
            'websiteId' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
            'hideDefaultLauncher' => true,
        ],
        [
            'enabled' => true,
            'provider' => 'crisp',
            'websiteId' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
            'baseUrl' => null,
            'customUrl' => null,
            'hideDefaultLauncher' => true,
        ],
    ],
    'chatwoot with trailing slash and snake_case keys' => [
        [
            'enabled' => true,
            'provider' => 'chatwoot',
            'website_id' => 'cw_token_12345',
            'base_url' => 'https://support.example.com/',
            'hide_default_launcher' => false,
        ],
        [
            'enabled' => true,
            'provider' => 'chatwoot',
            'websiteId' => 'cw_token_12345',
            'baseUrl' => 'https://support.example.com',
            'customUrl' => null,
            'hideDefaultLauncher' => false,
        ],
    ],
    'intercom' => [
        [
            'enabled' => true,
            'provider' => 'intercom',
            'websiteId' => 'ic_app_9988',
            'hideDefaultLauncher' => true,
        ],
        [
            'enabled' => true,
            'provider' => 'intercom',
            'websiteId' => 'ic_app_9988',
            'baseUrl' => null,
            'customUrl' => null,
            'hideDefaultLauncher' => true,
        ],
    ],
    'tawk' => [
        [
            'enabled' => true,
            'provider' => 'tawk',
            'websiteId' => '5f8a1b2c3d4e5f6a7b8c9d0e/1e2f3a4b5',
            'hideDefaultLauncher' => false,
        ],
        [
            'enabled' => true,
            'provider' => 'tawk',
            'websiteId' => '5f8a1b2c3d4e5f6a7b8c9d0e/1e2f3a4b5',
            'baseUrl' => null,
            'customUrl' => null,
            'hideDefaultLauncher' => false,
        ],
    ],
    'wired_support with default baseUrl' => [
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
            'baseUrl' => '',
            'hideDefaultLauncher' => true,
        ],
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
            'baseUrl' => 'https://support.wired.rs',
            'customUrl' => null,
            'hideDefaultLauncher' => true,
        ],
    ],
    'wired_support with custom baseUrl and trailing slash' => [
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
            'baseUrl' => 'https://help.wired.rs/',
            'hideDefaultLauncher' => false,
        ],
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
            'baseUrl' => 'https://help.wired.rs',
            'customUrl' => null,
            'hideDefaultLauncher' => false,
        ],
    ],
    'custom_url' => [
        [
            'enabled' => true,
            'provider' => 'custom_url',
            'customUrl' => 'https://help.example.com/contact?source=app',
            'hideDefaultLauncher' => false,
        ],
        [
            'enabled' => true,
            'provider' => 'custom_url',
            'websiteId' => null,
            'baseUrl' => null,
            'customUrl' => 'https://help.example.com/contact?source=app',
            'hideDefaultLauncher' => false,
        ],
    ],
]);

test('helpdesk settings rejects script injection and unsafe urls', function (array $input, string $errorKey) {
    expect(fn () => HelpdeskSettings::save($input))
        ->toThrow(ValidationException::class);

    try {
        HelpdeskSettings::save($input);
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($errorKey);
    }
})->with([
    'raw script tag in crisp websiteId' => [
        [
            'enabled' => true,
            'provider' => 'crisp',
            'websiteId' => 'abc123"><script>alert(1)</script>',
        ],
        'websiteId',
    ],
    'unknown provider' => [
        [
            'enabled' => true,
            'provider' => 'raw_html',
            'websiteId' => 'abcd1234',
        ],
        'provider',
    ],
    'http chatwoot baseUrl' => [
        [
            'enabled' => true,
            'provider' => 'chatwoot',
            'websiteId' => 'cw_token_1234',
            'baseUrl' => 'http://support.example.com',
        ],
        'baseUrl',
    ],
    'chatwoot baseUrl with query string' => [
        [
            'enabled' => true,
            'provider' => 'chatwoot',
            'websiteId' => 'cw_token_1234',
            'baseUrl' => 'https://support.example.com?evil=1',
        ],
        'baseUrl',
    ],
    'javascript customUrl' => [
        [
            'enabled' => true,
            'provider' => 'custom_url',
            'customUrl' => 'javascript:alert(1)',
        ],
        'customUrl',
    ],
    'http customUrl' => [
        [
            'enabled' => true,
            'provider' => 'custom_url',
            'customUrl' => 'http://help.example.com',
        ],
        'customUrl',
    ],
    'malformed tawk id without slash' => [
        [
            'enabled' => true,
            'provider' => 'tawk',
            'websiteId' => '5f8a1b2c3d4e5f6a7b8c9d0e',
        ],
        'websiteId',
    ],
    'enabled crisp missing websiteId' => [
        [
            'enabled' => true,
            'provider' => 'crisp',
            'websiteId' => null,
        ],
        'websiteId',
    ],
    'enabled chatwoot missing baseUrl' => [
        [
            'enabled' => true,
            'provider' => 'chatwoot',
            'websiteId' => 'cw_token_1234',
            'baseUrl' => null,
        ],
        'baseUrl',
    ],
    'invalid wired_support websiteId' => [
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'short',
        ],
        'websiteId',
    ],
    'http wired_support baseUrl' => [
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
            'baseUrl' => 'http://support.wired.rs',
        ],
        'baseUrl',
    ],
    'wired_support baseUrl with query string' => [
        [
            'enabled' => true,
            'provider' => 'wired_support',
            'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
            'baseUrl' => 'https://support.wired.rs?x=1',
        ],
        'baseUrl',
    ],
]);

test('helpdesk settings sanitizes corrupted database payloads defensively', function () {
    AppSetting::setValue(HelpdeskSettings::SETTING_KEY, [
        'enabled' => true,
        'provider' => 'crisp',
        'websiteId' => '<script>alert(1)</script>',
        'hideDefaultLauncher' => false,
    ]);

    $current = HelpdeskSettings::current();

    expect($current->websiteId)->toBeNull()
        ->and($current->isActive())->toBeFalse()
        ->and($current->rendersScript())->toBeFalse();
});

test('inertia shares safe public helpdesk config', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('helpdesk', [
                'enabled' => false,
                'provider' => null,
                'customUrl' => null,
                'hideDefaultLauncher' => false,
            ])
        );

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'crisp',
        'websiteId' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        'hideDefaultLauncher' => true,
    ]);

    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('helpdesk', [
                'enabled' => true,
                'provider' => 'crisp',
                'customUrl' => null,
                'hideDefaultLauncher' => true,
            ])
            ->missing('helpdesk.websiteId')
            ->missing('helpdesk.baseUrl')
        );

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'custom_url',
        'customUrl' => 'https://help.example.com/support',
        'hideDefaultLauncher' => false,
    ]);

    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('helpdesk', [
                'enabled' => true,
                'provider' => 'custom_url',
                'customUrl' => 'https://help.example.com/support',
                'hideDefaultLauncher' => false,
            ])
        );
});

test('helpdesk blade partial renders nothing when disabled or custom url', function () {
    expect(trim(view('partials.helpdesk')->render()))->toBe('');

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'custom_url',
        'customUrl' => 'https://help.example.com/support',
    ]);

    expect(trim(view('partials.helpdesk')->render()))->toBe('');
});

test('helpdesk blade partial renders crisp script and escapes authenticated user identity', function () {
    $user = User::factory()->create([
        'name' => 'Jane </script><script>alert(1)</script>',
        'email' => 'jane@example.com',
    ]);
    $this->actingAs($user);

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'crisp',
        'websiteId' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890',
        'hideDefaultLauncher' => true,
    ]);

    $html = view('partials.helpdesk')->render();

    expect($html)
        ->toContain('https://client.crisp.chat/l.js')
        ->toContain('a1b2c3d4-e5f6-7890-abcd-ef1234567890')
        ->toContain("window.\$crisp.push(['do', 'chat:hide']);")
        ->toContain('jane@example.com')
        ->not->toContain('</script><script>alert(1)</script>');
});

test('helpdesk blade partial renders chatwoot, intercom, and tawk scripts', function () {
    $user = User::factory()->create([
        'name' => 'Support User',
        'email' => 'support-user@example.com',
    ]);
    $this->actingAs($user);

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'chatwoot',
        'websiteId' => 'cw_token_12345',
        'baseUrl' => 'https://support.example.com',
        'hideDefaultLauncher' => true,
    ]);

    $chatwootHtml = view('partials.helpdesk')->render();
    expect($chatwootHtml)
        ->toContain('https:\/\/support.example.com')
        ->toContain('/packs/js/sdk.js')
        ->toContain('cw_token_12345')
        ->toContain('hideMessageBubble: true')
        ->toContain('support-user@example.com');

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'intercom',
        'websiteId' => 'ic_app_9988',
        'hideDefaultLauncher' => false,
    ]);

    $intercomHtml = view('partials.helpdesk')->render();
    expect($intercomHtml)
        ->toContain('https://widget.intercom.io/widget/')
        ->toContain('ic_app_9988')
        ->toContain('hide_default_launcher: false')
        ->toContain('support-user@example.com');

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => 'tawk',
        'websiteId' => '5f8a1b2c3d4e5f6a7b8c9d0e/1e2f3a4b5',
        'hideDefaultLauncher' => true,
    ]);

    $tawkHtml = view('partials.helpdesk')->render();
    expect($tawkHtml)
        ->toContain('https://embed.tawk.to/')
        ->toContain('5f8a1b2c3d4e5f6a7b8c9d0e\/1e2f3a4b5')
        ->toContain('Tawk_API.hideWidget()')
        ->toContain('support-user@example.com');
});

test('wired support init payload computes exact hmac-sha256 signature and metadata', function () {
    $secret = 'whsec_test_wired_support_secret_12345';
    config(['trypost.helpdesk.wired_support_hmac_secret' => $secret]);

    $plan = Plan::query()->firstOrFail();
    $account = Account::factory()->create(['plan_id' => $plan->id]);
    $user = User::factory()->create([
        'name' => 'Wired User',
        'email' => 'wired@example.com',
        'account_id' => $account->id,
        'locale' => Locale::PortugueseBrazil,
    ]);
    $workspace = Workspace::factory()->create(['account_id' => $account->id]);
    $user->update(['current_workspace_id' => $workspace->id]);
    $user->refresh();

    $settings = HelpdeskSettings::save([
        'enabled' => true,
        'provider' => HelpdeskSettings::PROVIDER_WIRED_SUPPORT,
        'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
        'baseUrl' => 'https://support.wired.rs',
        'hideDefaultLauncher' => true,
    ]);

    $timestamp = 1760000000;
    $payload = $settings->wiredSupportInitPayload($user, $timestamp);

    $expectedSig = hash_hmac(
        'sha256',
        "ws_pk_858939190816d1ebfc840cab1b2f70b0:{$user->id}:wired@example.com:{$timestamp}",
        $secret,
    );

    expect($payload)->toEqual([
        'publicKey' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
        'userId' => (string) $user->id,
        'email' => 'wired@example.com',
        'name' => 'Wired User',
        'metadata' => [
            'account_id' => (string) $account->id,
            'workspace_id' => (string) $workspace->id,
            'plan' => $plan->slug->value,
            'locale' => Locale::PortugueseBrazil->value,
        ],
        'timestamp' => $timestamp,
        'signature' => $expectedSig,
        'baseUrl' => 'https://support.wired.rs',
        'hideLauncher' => true,
        'theme' => [
            'accentColor' => '#c4276b',
            'backgroundColor' => '#faf7f1',
            'surfaceColor' => '#ffffff',
            'textColor' => '#1c1917',
            'mutedTextColor' => '#78716c',
            'borderColor' => '#e7e0d2',
            'headerBg' => '#faf7f1',
            'headerText' => '#1c1917',
            'borderRadius' => '16px',
            'brandName' => 'ai.ther Support',
        ],
    ]);

    expect($payload['theme']['accentColor'])->toBe('#c4276b')
        ->and($payload['theme']['brandName'])->toBe('ai.ther Support');

    expect($settings->wiredSupportInitPayload(null, $timestamp))->toBeNull();

    config(['trypost.helpdesk.wired_support_hmac_secret' => null]);
    expect($settings->wiredSupportInitPayload($user, $timestamp))->toBeNull();
});

test('helpdesk blade partial renders wired_support script without leaking secret and skips guests or missing secret', function () {
    $secret = 'super_secret_hmac_do_not_leak_999';
    config(['trypost.helpdesk.wired_support_hmac_secret' => $secret]);

    HelpdeskSettings::save([
        'enabled' => true,
        'provider' => HelpdeskSettings::PROVIDER_WIRED_SUPPORT,
        'websiteId' => 'ws_pk_858939190816d1ebfc840cab1b2f70b0',
        'baseUrl' => 'https://support.wired.rs',
        'hideDefaultLauncher' => true,
    ]);

    // Guest: must not render anything
    expect(trim(view('partials.helpdesk')->render()))->toBe('');

    $user = User::factory()->create([
        'name' => 'Alice Support',
        'email' => 'alice@example.com',
    ]);
    $this->actingAs($user);

    $html = view('partials.helpdesk')->render();

    expect($html)
        ->toContain('https:\/\/support.wired.rs\/widget.js')
        ->toContain('window.WiredSupport.init')
        ->toContain('ws_pk_858939190816d1ebfc840cab1b2f70b0')
        ->toContain('alice@example.com')
        ->toContain('signature\u0022:')
        ->not->toContain($secret);

    // Missing secret: must not render anything
    config(['trypost.helpdesk.wired_support_hmac_secret' => '']);
    expect(trim(view('partials.helpdesk')->render()))->toBe('');
});
