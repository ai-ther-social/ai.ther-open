<?php

declare(strict_types=1);

it('shows the documentation page', function (): void {
    $this->get(route('docs'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Docs'));
});
