<?php

declare(strict_types=1);

use App\Models\SocialAccount;

beforeEach(function () {
    config()->set('services.threads.client_secret', 'threads-app-secret');
});

test('callback URLs are reachable with GET for provider validation', function () {
    $this->getJson(route('meta.threads.deauthorize.info'))
        ->assertSuccessful()
        ->assertJson(['status' => 'ready', 'method' => 'POST']);

    $this->getJson(route('meta.threads.data-deletion.info'))
        ->assertSuccessful()
        ->assertJson(['status' => 'ready', 'method' => 'POST']);
});

test('deauthorization accepts a valid signed request and removes only the matching threads account', function () {
    $account = SocialAccount::factory()->threads()->create([
        'platform_user_id' => 'threads-user-123',
        'access_token' => 'must-not-leak',
    ]);
    $otherAccount = SocialAccount::factory()->threads()->create([
        'platform_user_id' => 'different-user',
    ]);

    $response = $this->postJson(route('meta.threads.deauthorize'), [
        'signed_request' => threadsSignedRequest(['user_id' => 'threads-user-123']),
    ]);

    $response->assertSuccessful()->assertJson(['success' => true]);
    expect($response->getContent())->not->toContain('must-not-leak')
        ->and(SocialAccount::find($account->id))->toBeNull()
        ->and(SocialAccount::find($otherAccount->id))->not->toBeNull();
});

test('data deletion returns the required confirmation response and its GET status endpoint', function () {
    $account = SocialAccount::factory()->threads()->create([
        'platform_user_id' => 'threads-user-456',
        'access_token' => 'private-threads-token',
    ]);

    $response = $this->postJson(route('meta.threads.data-deletion'), [
        'signed_request' => threadsSignedRequest(['user_id' => 'threads-user-456']),
    ]);

    $response->assertSuccessful()
        ->assertJsonStructure(['url', 'confirmation_code']);

    $confirmationCode = $response->json('confirmation_code');
    $response->assertJsonPath('url', route('meta.threads.data-deletion.status', $confirmationCode));
    expect($response->getContent())->not->toContain('private-threads-token')
        ->and(SocialAccount::find($account->id))->toBeNull();

    $this->getJson(route('meta.threads.data-deletion.status', $confirmationCode))
        ->assertSuccessful()
        ->assertJson([
            'status' => 'complete',
            'confirmation_code' => $confirmationCode,
        ]);
});

test('rejects an invalid signed request without touching accounts', function () {
    $account = SocialAccount::factory()->threads()->create([
        'platform_user_id' => 'threads-user-789',
    ]);

    $this->postJson(route('meta.threads.deauthorize'), [
        'signed_request' => threadsSignedRequest(['user_id' => 'threads-user-789'], 'wrong-secret'),
    ])->assertBadRequest();

    expect(SocialAccount::find($account->id))->not->toBeNull();
});

test('rejects signed requests without a user id and unknown deletion status codes', function () {
    $this->postJson(route('meta.threads.data-deletion'), [
        'signed_request' => threadsSignedRequest(['scope' => 'threads_basic']),
    ])->assertBadRequest();

    $this->getJson(route('meta.threads.data-deletion.status', 'unknown-code'))
        ->assertNotFound();
});

test('rejects a non-string signed request without exposing an application error', function () {
    $this->postJson(route('meta.threads.deauthorize'), [
        'signed_request' => ['malformed'],
    ])->assertBadRequest();
});

function threadsSignedRequest(array $payload, string $secret = 'threads-app-secret'): string
{
    $encodedPayload = rtrim(strtr(base64_encode(json_encode([
        'algorithm' => 'HMAC-SHA256',
        ...$payload,
    ], JSON_THROW_ON_ERROR)), '+/', '-_'), '=');
    $encodedSignature = rtrim(strtr(base64_encode(hash_hmac('sha256', $encodedPayload, $secret, true)), '+/', '-_'), '=');

    return "{$encodedSignature}.{$encodedPayload}";
}
