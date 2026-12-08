<?php

declare(strict_types=1);

test('the shared tokens match the design system', function () {
    $styles = file_get_contents(resource_path('css/app.css'));
    $buttons = file_get_contents(resource_path('js/components/ui/button/index.ts'));

    expect($styles)
        ->toContain('--primary: #f1c7d8;')
        ->toContain('--primary-foreground: #3a2444;')
        ->toContain('--primary-hover: #e8a9c4;')
        ->toContain('--primary-strong: #c4276b;')
        ->toContain('--primary-subtle: #f7e4ed;')
        ->toContain('--primary-text: #a31e59;')
        ->toContain('--ring: #c4276b;')
        ->toContain('--sidebar-primary: #f1c7d8;')
        ->toContain('--success-subtle: #dcefe5;')
        ->toContain('--success-text: #2f6b52;')
        ->toContain('--color-primary-strong: var(--primary-strong);')
        ->toContain('--foreground: #3a2444;')
        ->toContain('--border: #3a2444;')
        ->toContain('--border-strong: #3a2444;')
        ->toContain('--sidebar: #efeae3;')
        ->toContain('--success: #4e9b7b;')
        ->toContain('--color-success: var(--success);')
        ->toContain('--destructive-text: #8f2533;')
        ->toContain('--color-destructive-text: var(--destructive-text);')
        ->toContain('--critical: #f3b8bd;')
        ->toContain('--critical-hover: #ec9aa1;')
        ->toContain('--color-critical: var(--critical);')
        ->toContain("'Inter', ui-sans-serif")
        ->toContain("'Fredoka', ui-rounded, ui-sans-serif")
        ->toContain('--font-heading: var(--font-heading);')
        ->toContain('--radius: 0.75rem;')
        ->toContain('--text-sm: 14px;')
        ->toContain('--rating: #9a6a14;')
        ->toContain('--rating: #f3e3a4;')
        ->toContain('--color-rating: var(--rating);');

    expect($styles)->not->toContain('#fa5d19');

    expect(file_get_contents(resource_path('views/app.blade.php')))
        ->toContain('family=Fredoka:wght@400..700');

    expect(file_get_contents(resource_path('js/components/ui/badge/index.ts')))
        ->toContain('bg-success-subtle text-success-text');

    expect(file_get_contents(resource_path('js/components/ui/switch/Switch.vue')))
        ->toContain('data-[state=checked]:bg-primary-strong')
        ->not->toContain('bg-success');

    expect(file_get_contents(resource_path('js/components/app/command-palette/CommandPaletteItem.vue')))
        ->toContain('bg-primary-subtle')
        ->not->toContain('success');

    expect($buttons)
        ->toContain('border-2 border-brand-border-strong bg-primary-strong text-primary-strong-foreground shadow-xs hover:bg-primary-text-hover')
        ->toContain('border-2 border-brand-border-strong bg-critical text-foreground shadow-xs hover:bg-critical-hover')
        ->toContain('"default": "h-8 px-3"')
        ->toContain('"lg": "h-10 gap-2 px-4"');
});

test('post pages use the full-width design while retaining the composer', function () {
    $posts = file_get_contents(resource_path('js/pages/app/publish/Index.vue'));
    $tabs = file_get_contents(resource_path('js/components/app/publish/PublishTabs.vue'));
    $layout = file_get_contents(resource_path('js/layouts/AppSidebarLayout.vue'));

    expect($posts)
        ->toContain('<AppLayout full-width>')
        ->toContain('data-testid="posts-scroll"')
        ->toContain('<PublishTabs')
        ->toContain('<PostComposerDialog');

    expect($tabs)->toContain('data-testid="posts-tabs"');

    expect($layout)
        ->toContain('<SidebarProvider v-model:open="sidebarOpen"')
        ->toContain('<GlobalPostComposer />');
});
