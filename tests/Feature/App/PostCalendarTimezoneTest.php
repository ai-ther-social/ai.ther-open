<?php

declare(strict_types=1);

use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;
use Inertia\Testing\AssertableInertia;

test('calendar groups a post on the day it falls in the requested timezone', function () {
    config(['trypost.self_hosted' => true]);

    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    // 02:30 UTC do dia 10 é 23:30 do dia 09 em America/Sao_Paulo (UTC-3).
    $post = Post::factory()->scheduled()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
        'scheduled_at' => '2026-03-10 02:30:00',
    ]);

    $this->actingAs($user)
        ->get(route('app.calendar', [
            'view' => 'days',
            'day' => '2026-03-09',
            'tz' => 'America/Sao_Paulo',
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('displayTimezone', 'America/Sao_Paulo')
            ->where('posts.2026-03-09.0.id', $post->id));

    // No fuso UTC o mesmo post pertence ao dia 10.
    $this->actingAs($user)
        ->get(route('app.calendar', [
            'view' => 'days',
            'day' => '2026-03-10',
            'tz' => 'UTC',
        ]))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('posts.2026-03-10.0.id', $post->id));
});

test('calendar falls back to UTC when the timezone is invalid', function () {
    config(['trypost.self_hosted' => true]);

    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user)
        ->get(route('app.calendar', ['view' => 'days', 'tz' => 'Not/AZone']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->where('displayTimezone', 'UTC'));
});
