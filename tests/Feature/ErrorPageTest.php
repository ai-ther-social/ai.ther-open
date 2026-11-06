<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

test('forbidden web responses use the ai.ther error page', function () {
    Route::get('/testing/forbidden', fn () => abort(403));

    $response = $this->get('/testing/forbidden');

    $response
        ->assertForbidden()
        ->assertInertia(fn ($page) => $page
            ->component('ErrorPage')
            ->where('status', 403));
});

test('forbidden JSON responses keep their API shape', function () {
    Route::get('/testing/forbidden-json', fn () => abort(403));

    $response = $this->getJson('/testing/forbidden-json');

    $response->assertForbidden();
});
