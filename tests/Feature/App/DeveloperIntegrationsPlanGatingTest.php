<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Enums\Webhook\EventType;
use App\Models\AccessToken;
use App\Models\Plan;
use App\Models\User;
use App\Models\Webhook;
use App\Models\WebhookLog;
use App\Models\Workspace;
use App\Services\WebhookService;
use Illuminate\Support\Facades\Queue;

function setupAccountWithPlan(?Slug $slug, bool $selfHosted = false): array
{
    config(['trypost.self_hosted' => $selfHosted]);

    $plan = $slug !== null
        ? (Plan::where('slug', $slug)->first() ?? Plan::factory()->create([
            'slug' => $slug,
            'name' => $slug->label(),
            'workspace_limit' => $slug === Slug::Serafim || $slug === Slug::Workspaces ? null : 1,
        ]))
        : null;

    $user = User::factory()->create();
    $user->account->update([
        'plan_id' => $plan?->id,
        'trial_ends_at' => now()->addDays(7),
    ]);

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $mock = Mockery::mock(WebhookService::class);
    $mock->shouldReceive('assertEndpointAllowed')->andReturnNull();
    $mock->shouldReceive('ping')->andReturnNull();
    app()->instance(WebhookService::class, $mock);

    return [$user->fresh(['account.plan', 'currentWorkspace']), $workspace->fresh()];
}

function createExistingApiKey(User $user, Workspace $workspace): AccessToken
{
    $result = $user->createToken('Existing Key');
    $token = AccessToken::findOrFail($result->token->id);
    $token->forceFill(['workspace_id' => $workspace->id])->saveQuietly();

    return $token->refresh();
}

test('anjo plan sees api keys page as locked and cannot mutate api keys', function () {
    [$user, $workspace] = setupAccountWithPlan(Slug::Anjo);
    $existingToken = createExistingApiKey($user, $workspace);

    $this->actingAs($user)
        ->get(route('app.api-keys.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('app/settings/workspace/ApiKeys')
            ->where('canManageApiKeys', false)
            ->where('minimumPlan', 'Querubim')
            ->where('upgradeUrl', route('app.billing.index', ['upgrade' => 1]))
            ->where('auth.canUseApiKeys', false)
            ->where('auth.canUseWebhooks', false)
            ->where('sourceUrl', 'https://github.com/ai-ther-social/ai.ther-open')
        );

    $this->actingAs($user)
        ->post(route('app.api-keys.store'), ['name' => 'Blocked Key'])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('app.api-keys.regenerate', $existingToken->id))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('app.api-keys.destroy', $existingToken->id))
        ->assertForbidden();

    expect(AccessToken::where('workspace_id', $workspace->id)->where('name', 'Blocked Key')->exists())->toBeFalse()
        ->and($existingToken->fresh()->revoked)->toBeFalse();
});

test('anjo plan sees webhooks pages as locked and cannot mutate webhooks', function () {
    [$user, $workspace] = setupAccountWithPlan(Slug::Anjo);
    $webhook = Webhook::factory()->create([
        'workspace_id' => $workspace->id,
        'endpoint' => 'https://existing.example.com/hook',
    ]);
    $originalSecret = $webhook->signing_secret;
    $log = WebhookLog::factory()->create([
        'webhook_id' => $webhook->id,
    ]);

    $this->actingAs($user)
        ->get(route('app.webhooks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('app/webhooks/Index')
            ->where('canManageWebhooks', false)
            ->where('minimumPlan', 'Querubim')
            ->where('upgradeUrl', route('app.billing.index', ['upgrade' => 1]))
            ->where('auth.canUseWebhooks', false)
        );

    $this->actingAs($user)
        ->get(route('app.webhooks.show', $webhook))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('app/webhooks/Show')
            ->where('canManageWebhooks', false)
            ->where('minimumPlan', 'Querubim')
            ->where('upgradeUrl', route('app.billing.index', ['upgrade' => 1]))
        );

    $this->actingAs($user)
        ->post(route('app.webhooks.store'), [
            'endpoint' => 'https://blocked.example.com/hook',
            'events' => [EventType::PostPublished->value],
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->put(route('app.webhooks.update', $webhook), [
            'endpoint' => 'https://changed.example.com/hook',
        ])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('app.webhooks.send-test', $webhook))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('app.webhooks.rotate-secret', $webhook))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('app.webhooks.replay', [$webhook, $log]))
        ->assertForbidden();

    $this->actingAs($user)
        ->delete(route('app.webhooks.destroy', $webhook))
        ->assertForbidden();

    $webhook->refresh();
    expect($webhook->endpoint)->toBe('https://existing.example.com/hook')
        ->and($webhook->signing_secret)->toBe($originalSecret)
        ->and(Webhook::where('endpoint', 'https://blocked.example.com/hook')->exists())->toBeFalse();
});

test('eligible plans have full access to api keys and webhooks', function (Slug $slug) {
    [$user, $workspace] = setupAccountWithPlan($slug);

    $this->actingAs($user)
        ->get(route('app.api-keys.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canManageApiKeys', true)
            ->where('auth.canUseApiKeys', true)
            ->where('auth.canUseWebhooks', true)
        );

    $this->actingAs($user)
        ->post(route('app.api-keys.store'), ['name' => 'Allowed Key'])
        ->assertRedirect()
        ->assertSessionHas('flash.plainToken');

    $token = AccessToken::where('workspace_id', $workspace->id)
        ->where('name', 'Allowed Key')
        ->sole();

    $this->actingAs($user)
        ->post(route('app.api-keys.regenerate', $token->id))
        ->assertRedirect()
        ->assertSessionHas('flash.plainToken');

    $replacement = AccessToken::where('workspace_id', $workspace->id)
        ->where('revoked', false)
        ->sole();

    $this->actingAs($user)
        ->delete(route('app.api-keys.destroy', $replacement->id))
        ->assertRedirect();

    expect($replacement->fresh()->revoked)->toBeTrue();

    $this->actingAs($user)
        ->get(route('app.webhooks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canManageWebhooks', true)
        );

    $this->actingAs($user)
        ->post(route('app.webhooks.store'), [
            'endpoint' => 'https://allowed.example.com/hook',
            'events' => [EventType::PostPublished->value],
        ])
        ->assertRedirect();

    $webhook = Webhook::where('workspace_id', $workspace->id)
        ->where('endpoint', 'https://allowed.example.com/hook')
        ->sole();

    $this->actingAs($user)
        ->put(route('app.webhooks.update', $webhook), [
            'status' => 'disabled',
        ])
        ->assertRedirect();

    $this->actingAs($user)
        ->post(route('app.webhooks.send-test', $webhook))
        ->assertRedirect();

    $this->actingAs($user)
        ->post(route('app.webhooks.rotate-secret', $webhook))
        ->assertRedirect();

    $log = WebhookLog::factory()->create(['webhook_id' => $webhook->id]);
    Queue::fake();

    $this->actingAs($user)
        ->post(route('app.webhooks.replay', [$webhook, $log]))
        ->assertRedirect();

    $this->actingAs($user)
        ->delete(route('app.webhooks.destroy', $webhook))
        ->assertRedirect(route('app.webhooks.index'));
})->with([
    'querubim' => Slug::Querubim,
    'serafim' => Slug::Serafim,
    'workspaces legacy' => Slug::Workspaces,
]);

test('self-hosted mode always allows api keys and webhooks regardless of plan', function () {
    [$user] = setupAccountWithPlan(Slug::Anjo, selfHosted: true);

    $this->actingAs($user)
        ->get(route('app.api-keys.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canManageApiKeys', true)
            ->where('auth.canUseApiKeys', true)
            ->where('auth.canUseWebhooks', true)
        );

    $this->actingAs($user)
        ->post(route('app.api-keys.store'), ['name' => 'Self Hosted Key'])
        ->assertRedirect()
        ->assertSessionHas('flash.plainToken');

    $this->actingAs($user)
        ->get(route('app.webhooks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('canManageWebhooks', true)
        );

    $this->actingAs($user)
        ->post(route('app.webhooks.store'), [
            'endpoint' => 'https://selfhosted.example.com/hook',
            'events' => [EventType::PostPublished->value],
        ])
        ->assertRedirect();
});

test('cloud account without a plan cannot create api keys or webhooks', function () {
    [$user] = setupAccountWithPlan(null, selfHosted: false);

    expect($user->account->canUseApiKeys())->toBeFalse()
        ->and($user->account->canUseWebhooks())->toBeFalse();

    $this->actingAs($user)
        ->post(route('app.api-keys.store'), ['name' => 'No Plan Key'])
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('app.webhooks.store'), [
            'endpoint' => 'https://noplan.example.com/hook',
            'events' => [EventType::PostPublished->value],
        ])
        ->assertForbidden();
});
