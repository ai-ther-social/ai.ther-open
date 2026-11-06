<?php

declare(strict_types=1);

test('realtime client is scoped to authenticated app pages', function () {
    $globalBootstrap = file_get_contents(resource_path('js/app.ts'));
    $appLayout = file_get_contents(resource_path('js/layouts/app/AppSidebarLayout.vue'));

    expect($globalBootstrap)->not->toContain("import './echo';")
        ->and($appLayout)->toContain("import '@/echo';");
});
