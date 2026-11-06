<?php

declare(strict_types=1);

/**
 * The ai.ther rebrand: the fork owns the product's look and feel, so these
 * assertions describe the palette that ships (plum ink, candy accents, Fredoka
 * headings, offset shadows) rather than the upstream vendor's violet system.
 */
test('the shared tokens match the design system', function () {
    $styles = file_get_contents(resource_path('css/app.css'));
    $buttons = file_get_contents(resource_path('js/components/ui/button/index.ts'));

    expect($styles)
        ->toContain('--primary: #c4276b;')
        ->toContain('--primary-foreground: #ffffff;')
        ->toContain('--foreground: #3a2444;')
        ->toContain('--background: #faf7f1;')
        ->toContain('--card: #fffdf9;')
        ->toContain('--border: #3a2444;')
        ->toContain('--success: #4e9b7b;')
        ->toContain('--error: #c95762;')
        ->toContain('--warning: #c18c32;')
        ->toContain('--info: #8070ad;')
        ->toContain('--ring: #c4276b;')
        ->toContain('--sidebar: #efeae3;')
        ->toContain('--sidebar-primary: #c4276b;')
        ->toContain('--candy-peach: #f4b79a;')
        ->toContain('--candy-mint: #bfe3d0;')
        ->toContain('--color-primary: var(--primary);')
        ->toContain('--color-success: var(--success);')
        ->toContain('--color-sidebar: var(--sidebar);')
        ->toContain('Inter, ui-sans-serif')
        ->toContain('Fredoka, ui-rounded')
        ->toContain('--radius: 0.75rem;')
        ->toContain('--shadow: 4px 4px 0 0 #3a2444;');

    // The upstream vendor's orange must not survive the rebrand.
    expect($styles)->not->toContain('#fa5d19');

    expect(file_get_contents(resource_path('views/app.blade.php')))
        ->toContain('family=Fredoka');

    expect($buttons)
        ->toContain('border-2 border-foreground bg-primary text-primary-foreground shadow-xs hover:shadow-sm')
        ->toContain('"default": "h-10 px-4 py-2 has-[>svg]:px-3"')
        ->toContain('"lg": "h-11 rounded-md px-6 has-[>svg]:px-4"');

    // The brand's chunky 2px ink border and offset shadow live on the base
    // controls, so every screen inherits them instead of restyling per page.
    foreach (['input/Input.vue', 'textarea/Textarea.vue', 'card/Card.vue', 'select/SelectTrigger.vue', 'switch/Switch.vue'] as $component) {
        expect(file_get_contents(resource_path("js/components/ui/{$component}")))
            ->toContain('border-2 border-foreground');
    }
});

test('post pages use the full-width design while retaining the composer', function () {
    $posts = file_get_contents(resource_path('js/pages/publish/Index.vue'));
    $tabs = file_get_contents(resource_path('js/components/publish/PublishTabs.vue'));
    $layout = file_get_contents(resource_path('js/layouts/app/AppSidebarLayout.vue'));

    expect($posts)
        ->toContain('<AppLayout full-width>')
        ->toContain('data-testid="posts-scroll"')
        ->toContain('<PublishTabs')
        ->toContain('<PostComposerDialog');

    expect($tabs)->toContain('data-testid="posts-tabs"');

    expect($layout)->toContain('<SidebarProvider');
});
