<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;
use App\Services\UnsplashService;

/**
 * Unsplash attribution links must tag referrals as ai.ther, never as the
 * upstream project the app was forked from.
 */
test('unsplash attribution links carry the ai.ther referral tag', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create(['user_id' => $user->id]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->mock(UnsplashService::class)
        ->shouldReceive('trending')
        ->andReturn([[
            'id' => 'photo-1',
            'url_small' => 'https://images.unsplash.test/photo-1/small.jpg',
            'url_regular' => 'https://images.unsplash.test/photo-1/regular.jpg',
            'url_full' => 'https://images.unsplash.test/photo-1/full.jpg',
            'download_location' => 'https://api.unsplash.test/photos/photo-1/download',
            'description' => 'A test photo',
            'width' => 1200,
            'height' => 800,
            'author' => [
                'name' => 'Jane Doe',
                'url' => 'https://unsplash.test/@janedoe',
            ],
        ]]);

    $this->actingAs($user);

    $page = visit(route('app.assets.index'));

    // Open the stock photos tab (the second gallery tab); trending is fetched
    // when it mounts. A real click drives the trigger's pointer handler.
    $page->click('css=[role="tablist"] [role="tab"]:nth-child(2)');

    $page->assertAttributeContains(
        'a[href^="https://unsplash.test/@janedoe"]',
        'href',
        'utm_source=ai.ther',
    )->assertAttributeContains(
        'a[href^="https://unsplash.com/"]',
        'href',
        'utm_source=ai.ther',
    )->assertNoJavaScriptErrors();
});
