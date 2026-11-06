<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Models\Plan;
use App\Models\User;
use App\Models\Workspace;

pest()->browser()->timeout(15000);

/**
 * Wait for a data-testid element to mount and lay out. Pest browser assertions
 * do not auto-wait on SPA paint.
 */
function waitForSidebarTestId(mixed $page, string $testId): void
{
    $page->script(<<<JS
        (async () => {
            const sel = '[data-testid="{$testId}"]';
            for (let i = 0; i < 100; i++) {
                const el = document.querySelector(sel);
                if (el && el.getBoundingClientRect().height > 0) return;
                await new Promise((r) => setTimeout(r, 50));
            }
        })();
    JS);

    waitForWebFonts($page);
}

function waitForSidebarPath(mixed $page, string $path): void
{
    $page->script(<<<JS
        (async () => {
            for (let i = 0; i < 200; i++) {
                if (window.location.pathname === '{$path}') return;
                await new Promise((r) => setTimeout(r, 50));
            }
        })();
    JS);
}

function sidebarTestUser(): User
{
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    return $user;
}

test('desktop sidebar collapses to animated icons and expands again', function () {
    $this->actingAs(sidebarTestUser());

    $page = visit(route('app.calendar'))->resize(1280, 800);

    waitForSidebarTestId($page, 'sidebar-ear-toggle');

    $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');

            if (sidebar?.dataset.state === 'collapsed') {
                document.querySelector('[data-testid="sidebar-ear-toggle"]')?.click();
            }
        })()
    JS);

    $page->wait(1);

    $earMotion = $page->script(<<<'JS'
        (async () => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');
            const panel = sidebar?.querySelector('[data-sidebar="sidebar"]');
            const toggle = sidebar?.querySelector('[data-testid="sidebar-ear-toggle"]');
            const createPostButton = sidebar?.querySelector('[data-testid="sidebar-create-post-button"]');
            const panelBefore = panel?.getBoundingClientRect();
            const anchor = toggle?.parentElement;
            const anchorBefore = anchor?.getBoundingClientRect();
            const earTransformBefore = toggle ? getComputedStyle(toggle).transform : null;
            const createPostBefore = createPostButton?.getBoundingClientRect();

            toggle?.click();
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

            const anchorStart = anchor?.getBoundingClientRect();
            const panelStart = panel?.getBoundingClientRect();
            const earTransition = toggle ? getComputedStyle(toggle) : null;
            const panelTransition = panel?.parentElement
                ? getComputedStyle(panel.parentElement)
                : null;
            const frontFace = toggle?.querySelector('[data-testid="sidebar-ear-face"]');
            const backFace = toggle?.querySelector('[data-testid="sidebar-inner-ear-face"]');
            const paperSheen = toggle?.querySelector('.sidebar-ear-sheen');
            const paperSheenAnimation = paperSheen
                ? getComputedStyle(paperSheen).animationName
                : null;

            await new Promise((resolve) => setTimeout(resolve, 80));

            const anchorMiddle = anchor?.getBoundingClientRect();
            const panelMiddle = panel?.getBoundingClientRect();
            const earTransformAtMiddle = toggle ? getComputedStyle(toggle).transform : null;
            const contentModeAtMiddle = sidebar?.dataset.collapsible ?? null;

            await new Promise((resolve) => setTimeout(resolve, 260));

            const anchorEnd = anchor?.getBoundingClientRect();
            const panelEnd = panel?.getBoundingClientRect();
            const createPostEnd = createPostButton?.getBoundingClientRect();
            const earTransformAtEnd = toggle ? getComputedStyle(toggle).transform : null;
            const contentModeAtEnd = sidebar?.dataset.collapsible ?? null;

            return {
                startsAtExpandedEdge: Boolean(
                    panelBefore
                    && anchorBefore
                    && Math.abs(anchorBefore.left - (panelBefore.right - 1)) <= 0.25
                ),
                tracksAtStart: Boolean(
                    panelStart
                    && anchorStart
                    && Math.abs(anchorStart.left - (panelStart.right - 1)) <= 0.25
                ),
                tracksAtMiddle: Boolean(
                    panelMiddle
                    && anchorMiddle
                    && Math.abs(anchorMiddle.left - (panelMiddle.right - 1)) <= 0.25
                ),
                tracksAtEnd: Boolean(
                    panelEnd
                    && anchorEnd
                    && Math.abs(anchorEnd.left - (panelEnd.right - 1)) <= 0.25
                ),
                anchorInsidePanel: Boolean(
                    panel && anchor && panel.contains(anchor)
                ),
                anchorPosition: anchor ? getComputedStyle(anchor).position : null,
                earTransitionProperty: earTransition?.transitionProperty ?? null,
                earTransitionDuration: earTransition?.transitionDuration ?? null,
                earTransitionTiming: earTransition?.transitionTimingFunction ?? null,
                panelTransitionTiming: panelTransition?.transitionTimingFunction ?? null,
                singlePaperElement: Boolean(
                    toggle
                    && frontFace
                    && backFace
                    && toggle.querySelectorAll(':scope > .sidebar-ear-face').length === 2
                    && getComputedStyle(frontFace).backfaceVisibility === 'hidden'
                    && getComputedStyle(backFace).backfaceVisibility === 'hidden'
                ),
                foldsContinuously: Boolean(
                    earTransformBefore
                    && earTransformAtMiddle
                    && earTransformAtEnd
                    && earTransformAtMiddle !== earTransformBefore
                    && earTransformAtMiddle !== earTransformAtEnd
                ),
                foldTracksPanel: Boolean(
                    panelBefore
                    && panelMiddle
                    && panelEnd
                    && earTransformAtMiddle
                    && Math.abs(
                        (
                            Math.acos(
                                Math.max(
                                    -1,
                                    Math.min(
                                        1,
                                        new DOMMatrixReadOnly(earTransformAtMiddle).m11,
                                    ),
                                ),
                            ) / Math.PI
                        )
                        - (
                            (panelMiddle.width - panelEnd.width)
                            / (panelBefore.width - panelEnd.width)
                        )
                    ) <= 0.01
                ),
                contentTracksCollapse:
                    contentModeAtMiddle === 'icon'
                    && contentModeAtEnd === 'icon',
                paperSheenAnimation,
                createPostTracksCollapse: Boolean(
                    createPostBefore
                    && createPostEnd
                    && createPostBefore.width > createPostEnd.width
                    && Math.abs(createPostEnd.width - 40) <= 1
                ),
            };
        })()
    JS);

    expect($earMotion['startsAtExpandedEdge'])->toBeTrue();
    expect($earMotion['tracksAtStart'])->toBeTrue();
    expect($earMotion['tracksAtMiddle'])->toBeTrue();
    expect($earMotion['tracksAtEnd'])->toBeTrue();
    expect($earMotion['anchorInsidePanel'])->toBeTrue();
    expect($earMotion['anchorPosition'])->toBe('absolute');
    expect($earMotion['earTransitionProperty'])->toBe('transform');
    expect($earMotion['earTransitionDuration'])->toBe('0.2s');
    expect($earMotion['earTransitionTiming'])->toBe('cubic-bezier(0.4, 0, 0.2, 1)');
    expect($earMotion['panelTransitionTiming'])->toBe($earMotion['earTransitionTiming']);
    expect($earMotion['singlePaperElement'])->toBeTrue();
    expect($earMotion['foldsContinuously'])->toBeTrue();
    expect($earMotion['foldTracksPanel'])->toBeTrue();
    expect($earMotion['contentTracksCollapse'])->toBeTrue();
    expect($earMotion['paperSheenAnimation'])->toContain('aither-ear-fold-sheen');
    expect($earMotion['createPostTracksCollapse'])->toBeTrue();

    $collapsed = $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"][data-state="collapsed"]');
            const panel = sidebar?.querySelector('[data-sidebar="sidebar"]');
            const brand = sidebar?.querySelector('a[href="/app"]');
            const panelRect = panel?.getBoundingClientRect();
            const trigger = sidebar?.querySelector('[data-testid="sidebar-ear-toggle"]');
            const triggerRect = trigger?.getBoundingClientRect();
            const ear = sidebar?.querySelector('[data-testid="sidebar-ear-shape"]')?.parentElement;
            const earRect = ear?.getBoundingClientRect();
            const chevron = sidebar?.querySelector('[data-testid="sidebar-ear-chevron"]');
            const creaseMask = sidebar?.querySelector('[data-testid="sidebar-ear-crease-mask"]');
            const crease = sidebar?.querySelector('.sidebar-ear-fold-line');
            const chevronRect = chevron?.getBoundingClientRect();
            const containedSelectors = [
                'a[href="/app"]',
                '[data-testid="sidebar-workspace-menu"]',
                '[data-testid="sidebar-workspace-menu"] [data-slot="avatar"]',
                'a[href="/app/calendar"]',
                'a[href="/app/analytics"]',
            ];
            const containedElements = containedSelectors
                .map((selector) => sidebar?.querySelector(selector))
                .filter(Boolean);
            const centers = containedElements.map((element) => {
                const rect = element.getBoundingClientRect();

                return rect.left + (rect.width / 2);
            });

            return {
                state: sidebar?.dataset.state ?? null,
                width: Math.round(panelRect?.width ?? 0),
                panelTopRightRadius: panel
                    ? getComputedStyle(panel).borderTopRightRadius
                    : null,
                brandVisible: Boolean(
                    brand
                    && getComputedStyle(brand).display !== 'none'
                    && brand.getBoundingClientRect().width > 0
                ),
                triggerAttachedToEdge: Boolean(
                    panelRect
                    && triggerRect
                    && triggerRect.left < panelRect.right
                    && triggerRect.right > panelRect.right
                    && triggerRect.height >= 28
                ),
                triggerTopOffset: panelRect && triggerRect
                    ? triggerRect.top - panelRect.top
                    : null,
                hasEarShape: Boolean(
                    sidebar?.querySelector('[data-testid="sidebar-ear-shape"]')
                ),
                hasEarChevron: Boolean(chevron),
                creaseMaskPath: creaseMask?.getAttribute('d') ?? null,
                creaseOpacity: crease ? getComputedStyle(crease).opacity : null,
                chevronCenterDeltaX: earRect && chevronRect
                    ? (chevronRect.left + (chevronRect.width / 2)) - (earRect.left + 8)
                    : null,
                chevronCenterDeltaY: earRect && chevronRect
                    ? (chevronRect.top + (chevronRect.height / 2)) - (earRect.top + 24)
                    : null,
                elementsContained: Boolean(
                    panelRect
                    && containedElements.length === containedSelectors.length
                    && containedElements.every((element) => {
                        const rect = element.getBoundingClientRect();

                        return rect.left >= panelRect.left && rect.right <= panelRect.right;
                    })
                ),
                maxCenterDelta: panelRect
                    ? Math.max(
                        ...centers.map((center) => Math.abs(
                            center - (panelRect.left + (panelRect.width / 2))
                        )),
                    )
                    : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        })()
    JS);

    expect($collapsed['state'])->toBe('collapsed');
    expect($collapsed['width'])->toBeGreaterThan(0)->toBeLessThanOrEqual(72);
    expect($collapsed['panelTopRightRadius'])->toBe('16px');
    expect($collapsed['brandVisible'])->toBeTrue();
    expect($collapsed['triggerAttachedToEdge'])->toBeTrue();
    expect($collapsed['triggerTopOffset'])->toBeGreaterThanOrEqual(11.75)
        ->toBeLessThanOrEqual(12.25);
    expect($collapsed['hasEarShape'])->toBeTrue();
    expect($collapsed['hasEarChevron'])->toBeTrue();
    expect($collapsed['creaseMaskPath'])->toBe('M0 10V38');
    expect($collapsed['creaseOpacity'])->toBe('0.25');
    expect(abs($collapsed['chevronCenterDeltaX']))->toBeLessThanOrEqual(0.25);
    expect(abs($collapsed['chevronCenterDeltaY']))->toBeLessThanOrEqual(0.25);
    expect($collapsed['elementsContained'])->toBeTrue();
    expect($collapsed['maxCenterDelta'])->toBeLessThanOrEqual(1);
    expect($collapsed['overflow'])->toBeLessThanOrEqual(2);

    $zoomedTriggerTopOffset = $page->script(<<<'JS'
        (() => {
            document.documentElement.style.zoom = '0.9';

            const sidebar = document.querySelector('[data-slot="sidebar"][data-state="collapsed"]');
            const panel = sidebar?.querySelector('[data-sidebar="sidebar"]');
            const trigger = sidebar?.querySelector('[data-testid="sidebar-ear-toggle"]');
            const panelRect = panel?.getBoundingClientRect();
            const triggerRect = trigger?.getBoundingClientRect();
            const offset = panelRect && triggerRect
                ? triggerRect.top - panelRect.top
                : null;

            document.documentElement.style.zoom = '';

            return offset;
        })()
    JS);

    expect($zoomedTriggerTopOffset)->not->toBeNull();
    expect($zoomedTriggerTopOffset)->toBeGreaterThanOrEqual(9.75)
        ->toBeLessThanOrEqual(10.25);

    $triggerBeforeHover = $page->script(<<<'JS'
        (() => {
            const rect = document
                .querySelector('[data-testid="sidebar-ear-toggle"]')
                ?.getBoundingClientRect();

            return rect
                ? [rect.x, rect.y, rect.width, rect.height]
                : null;
        })()
    JS);

    $page->hover('@sidebar-ear-toggle')->wait(1);

    $hoveredPaper = $page->script(<<<'JS'
        (() => {
            const trigger = document.querySelector('[data-testid="sidebar-ear-toggle"]');
            const face = trigger?.querySelector('[data-testid="sidebar-ear-face"]');
            const rect = trigger?.getBoundingClientRect();
            const hitTarget = rect
                ? document.elementFromPoint(
                    rect.left + (rect.width / 2),
                    rect.top + (rect.height / 2),
                )
                : null;

            return {
                rect: rect
                    ? [rect.x, rect.y, rect.width, rect.height]
                    : null,
                faceTransform: face ? getComputedStyle(face).transform : null,
                stableHitTarget: hitTarget?.closest('button') === trigger,
            };
        })()
    JS);

    expect($hoveredPaper['rect'])->toBe($triggerBeforeHover);
    expect($hoveredPaper['faceTransform'])->not->toBe('none');
    expect($hoveredPaper['stableHitTarget'])->toBeTrue();

    $page->hover('a[href="/app/analytics"]');

    $animationName = $page->script(<<<'JS'
        (() => getComputedStyle(document.querySelector('a[href="/app/analytics"] svg')).animationName)()
    JS);

    expect($animationName)->toContain('aither-icon-pop');

    $collapsedHitTargets = $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector(
                '[data-slot="sidebar"][data-state="collapsed"]',
            );
            const links = Array.from(sidebar?.querySelectorAll('a[href]') ?? [])
                .filter((link) => {
                    const rect = link.getBoundingClientRect();
                    const style = getComputedStyle(link);

                    return rect.width > 0
                        && rect.height > 0
                        && Number(style.opacity) > 0
                        && style.pointerEvents !== 'none';
                });
            const hiddenLabels = Array.from(
                sidebar?.querySelectorAll('[data-sidebar="group-label"]') ?? [],
            );

            const everyLinkReceivesPointer = links.every((link) => {
                const rect = link.getBoundingClientRect();
                const hitTarget = document.elementFromPoint(
                    rect.left + (rect.width / 2),
                    rect.top + (rect.height / 2),
                );

                return hitTarget?.closest('a[href]') === link;
            });

            return everyLinkReceivesPointer
                && hiddenLabels.every(
                    (label) => getComputedStyle(label).pointerEvents === 'none',
                );
        })()
    JS);

    expect($collapsedHitTargets)->toBeTrue();

    $page->click('a[href="/app/posts/draft"]');

    waitForSidebarPath($page, '/app/posts/draft');

    $earOpenMotion = $page->script(<<<'JS'
        (async () => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');
            const panel = sidebar?.querySelector('[data-sidebar="sidebar"]');
            const toggle = sidebar?.querySelector('[data-testid="sidebar-ear-toggle"]');
            const anchor = toggle?.parentElement;
            const createPostButton = sidebar?.querySelector('[data-testid="sidebar-create-post-button"]');
            const panelBefore = panel?.getBoundingClientRect();
            const createPostBefore = createPostButton?.getBoundingClientRect();
            const earTransformBefore = toggle ? getComputedStyle(toggle).transform : null;

            toggle?.click();
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));

            const anchorStart = anchor?.getBoundingClientRect();
            const panelStart = panel?.getBoundingClientRect();
            const createPostStart = createPostButton?.getBoundingClientRect();

            await new Promise((resolve) => setTimeout(resolve, 80));

            const anchorMiddle = anchor?.getBoundingClientRect();
            const panelMiddle = panel?.getBoundingClientRect();
            const createPostMiddle = createPostButton?.getBoundingClientRect();
            const earTransformAtMiddle = toggle ? getComputedStyle(toggle).transform : null;

            await new Promise((resolve) => setTimeout(resolve, 260));

            const anchorEnd = anchor?.getBoundingClientRect();
            const panelEnd = panel?.getBoundingClientRect();
            const createPostEnd = createPostButton?.getBoundingClientRect();
            const earTransformAtEnd = toggle ? getComputedStyle(toggle).transform : null;

            return {
                tracksAtStart: Boolean(
                    panelStart
                    && anchorStart
                    && Math.abs(anchorStart.left - (panelStart.right - 1)) <= 0.25
                ),
                tracksAtMiddle: Boolean(
                    panelMiddle
                    && anchorMiddle
                    && Math.abs(anchorMiddle.left - (panelMiddle.right - 1)) <= 0.25
                ),
                tracksAtEnd: Boolean(
                    panelEnd
                    && anchorEnd
                    && Math.abs(anchorEnd.left - (panelEnd.right - 1)) <= 0.25
                ),
                foldsContinuously: Boolean(
                    earTransformBefore
                    && earTransformAtMiddle
                    && earTransformAtEnd
                    && earTransformAtMiddle !== earTransformBefore
                    && earTransformAtMiddle !== earTransformAtEnd
                ),
                foldTracksPanel: Boolean(
                    panelBefore
                    && panelMiddle
                    && panelEnd
                    && earTransformAtMiddle
                    && Math.abs(
                        (
                            Math.acos(
                                Math.max(
                                    -1,
                                    Math.min(
                                        1,
                                        new DOMMatrixReadOnly(earTransformAtMiddle).m11,
                                    ),
                                ),
                            ) / Math.PI
                        )
                        - (
                            (panelMiddle.width - panelBefore.width)
                            / (panelEnd.width - panelBefore.width)
                        )
                    ) <= 0.01
                ),
                createPostTracksExpansion: Boolean(
                    createPostBefore
                    && createPostStart
                    && createPostMiddle
                    && createPostEnd
                    && createPostBefore.width < createPostEnd.width
                    && Math.abs(createPostEnd.width - 212) <= 1
                    && [
                        [panelStart, createPostStart],
                        [panelMiddle, createPostMiddle],
                        [panelEnd, createPostEnd],
                    ].every(([panelRect, buttonRect]) => (
                        panelRect
                        && buttonRect
                        && Math.abs(
                            (buttonRect.left + (buttonRect.width / 2))
                            - (panelRect.left + (panelRect.width / 2))
                        ) <= 1
                    ))
                ),
            };
        })()
    JS);

    expect($earOpenMotion['tracksAtStart'])->toBeTrue();
    expect($earOpenMotion['tracksAtMiddle'])->toBeTrue();
    expect($earOpenMotion['tracksAtEnd'])->toBeTrue();
    expect($earOpenMotion['foldsContinuously'])->toBeTrue();
    expect($earOpenMotion['foldTracksPanel'])->toBeTrue();
    expect($earOpenMotion['createPostTracksExpansion'])->toBeTrue();

    $expandedEar = $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"][data-state="expanded"]');
            const panel = sidebar?.querySelector('[data-sidebar="sidebar"]');
            const trigger = sidebar?.querySelector('[data-testid="sidebar-ear-toggle"]');
            const shape = sidebar?.querySelector('[data-testid="sidebar-inner-ear-shape"]');
            const chevron = sidebar?.querySelector('[data-testid="sidebar-inner-ear-chevron"]');
            const panelRect = panel?.getBoundingClientRect();
            const triggerRect = trigger?.getBoundingClientRect();
            const shapeRect = shape?.getBoundingClientRect();
            const chevronRect = chevron?.getBoundingClientRect();

            return {
                isInsidePanel: Boolean(
                    panelRect
                    && triggerRect
                    && triggerRect.left >= panelRect.left
                    && Math.abs(triggerRect.right - (panelRect.right - 1)) <= 2
                ),
                isTopAligned: Boolean(
                    panelRect
                    && triggerRect
                    && Math.abs((triggerRect.top - panelRect.top) - 12) <= 0.25
                ),
                hasCompactWidth: Boolean(
                    triggerRect
                    && triggerRect.width <= 16.25
                ),
                topRadiusConnectsFromPanel: shape
                    ? getComputedStyle(shape).scale === '-1 1'
                    : false,
                chevronCentered: Boolean(
                    triggerRect
                    && chevronRect
                    && Math.abs(
                        (chevronRect.left + (chevronRect.width / 2))
                        - (triggerRect.left + (triggerRect.width / 2))
                    ) <= 0.25
                    && Math.abs(
                        (chevronRect.top + (chevronRect.height / 2))
                        - (triggerRect.top + 24)
                    ) <= 0.25
                ),
                shapeContained: Boolean(
                    triggerRect
                    && shapeRect
                    && Math.abs(shapeRect.left - triggerRect.left) <= 0.25
                    && Math.abs(shapeRect.right - triggerRect.right) <= 0.25
                ),
            };
        })()
    JS);

    expect($expandedEar['isInsidePanel'])->toBeTrue();
    expect($expandedEar['isTopAligned'])->toBeTrue();
    expect($expandedEar['hasCompactWidth'])->toBeTrue();
    expect($expandedEar['topRadiusConnectsFromPanel'])->toBeTrue();
    expect($expandedEar['chevronCentered'])->toBeTrue();
    expect($expandedEar['shapeContained'])->toBeTrue();

    $page->hover('@notification-bell-button');

    $notificationBell = $page->script(<<<'JS'
        (() => {
            const button = document.querySelector('[data-testid="notification-bell-button"]');
            const icon = document.querySelector('[data-testid="notification-bell-icon"]');
            const before = button?.getBoundingClientRect();
            const after = button?.getBoundingClientRect();

            return {
                animationName: icon ? getComputedStyle(icon).animationName : null,
                stableButton: Boolean(
                    before
                    && after
                    && before.x === after.x
                    && before.y === after.y
                    && before.width === after.width
                    && before.height === after.height
                ),
            };
        })()
    JS);

    expect($notificationBell['animationName'])->toContain('aither-bell-ring');
    expect($notificationBell['stableButton'])->toBeTrue();

    $page->assertScript(
        'document.querySelector(\'[data-slot="sidebar"][data-state="expanded"]\')?.dataset.state',
        'expanded',
    );

    $page->click('a[href="/app/analytics"]');

    waitForSidebarPath($page, '/app/analytics');
    waitForSidebarTestId($page, 'analytics-empty-state');

    $page->assertVisible('@analytics-empty-state')
        ->assertScript(
            <<<'JS'
                (() => {
                    const emptyState = document.querySelector('[data-testid="analytics-empty-state"]');

                    return Boolean(
                        emptyState
                        && emptyState.getBoundingClientRect().height >= 200
                        && document.documentElement.scrollWidth - window.innerWidth <= 2
                    );
                })()
            JS,
            true,
        )
        ->assertNoJavaScriptErrors();
});

test('mobile sidebar opens as a drawer without horizontal overflow', function () {
    $this->actingAs(sidebarTestUser());

    $page = visit(route('app.calendar'))->resize(390, 844);

    waitForSidebarTestId($page, 'mobile-sidebar-toggle');

    $page->assertVisible('@mobile-sidebar-toggle')
        ->assertScript(
            <<<'JS'
                (() => {
                    const trigger = document.querySelector('[data-testid="mobile-sidebar-toggle"]');

                    return trigger?.dataset.sidebarState === 'closed'
                        && Boolean(trigger.querySelector('[data-testid="sidebar-expand-icon"]'));
                })()
            JS,
            true,
        )
        ->click('@mobile-sidebar-toggle')
        ->wait(1);

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->assertScript(
        <<<'JS'
            (() => {
                const trigger = document.querySelector('[data-testid="mobile-sidebar-toggle"]');

                return trigger?.dataset.sidebarState === 'open'
                    && Boolean(trigger.querySelector('[data-testid="sidebar-collapse-icon"]'));
            })()
        JS,
        true,
    );

    $drawer = $page->script(<<<'JS'
        (() => {
            const drawer = document.querySelector('[data-sidebar="sidebar"][data-mobile="true"]');
            const rect = drawer?.getBoundingClientRect();

            return {
                visible: Boolean(rect && rect.width > 0 && rect.right > 0),
                width: Math.round(rect?.width ?? 0),
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        })()
    JS);

    expect($drawer['visible'])->toBeTrue();
    expect($drawer['width'])->toBeGreaterThan(0)->toBeLessThanOrEqual(390);
    expect($drawer['overflow'])->toBeLessThanOrEqual(2);

    $page->assertVisible('@sidebar-toggle')
        ->click('@sidebar-toggle')
        ->wait(1)
        ->assertScript(
            'document.querySelector(\'[data-sidebar="sidebar"][data-mobile="true"]\') === null',
            true,
        )
        ->assertNoJavaScriptErrors();
});

test('workspace creation stays visible at the plan limit and focuses the next plan', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::query()->where('slug', 'anjo')->firstOrFail();
    $user = User::factory()->create();
    $user->account->update(['plan_id' => $plan->id]);
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    subscribeAccount($user->account);

    $this->actingAs($user);

    $page = visit(route('app.calendar'));

    waitForSidebarTestId($page, 'sidebar-workspace-menu');
    $page->click('@sidebar-workspace-menu');
    waitForSidebarTestId($page, 'plan-upgrade-badge');

    $page
        ->assertVisible('@sidebar-create-workspace-upgrade')
        ->assertVisible('@plan-upgrade-badge')
        ->assertScript(
            <<<'JS'
                (() => {
                    const row = document.querySelector('[data-testid="sidebar-create-workspace-upgrade"]');
                    const badge = row?.querySelector('[data-testid="plan-upgrade-badge"]');

                    if (! row || ! badge) {
                        return false;
                    }

                    const rowRect = row.getBoundingClientRect();
                    const badgeRect = badge.getBoundingClientRect();

                    return badgeRect.left >= rowRect.left
                        && badgeRect.right <= rowRect.right
                        && badgeRect.top >= rowRect.top
                        && badgeRect.bottom <= rowRect.bottom
                        && badge.scrollWidth - badge.clientWidth <= 2
                        && row.scrollWidth - row.clientWidth <= 2;
                })()
            JS,
            true,
        )
        ->click('@plan-upgrade-badge');

    waitForSidebarPath($page, '/app/settings/account/billing');

    $page
        ->assertPathIs('/app/settings/account/billing')
        ->assertQueryStringHas('plan', 'querubim')
        ->assertSee('Querubim')
        ->assertNoJavaScriptErrors();
});

test('account owners see account and workspace settings in the sidebar menu', function () {
    config(['trypost.self_hosted' => false]);

    $plan = Plan::query()->where('slug', Slug::Anjo)->firstOrFail();
    $user = User::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
    $user->account->update(['plan_id' => $plan->id]);
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    SocialAccount::factory()->count(2)->create(['workspace_id' => $workspace->id]);

    subscribeAccount($user->account);

    $this->actingAs($user);

    $page = visit(route('app.calendar'));

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->assertVisible('@sidebar-workspace-menu')
        ->click('@sidebar-workspace-menu');

    waitForSidebarTestId($page, 'logout-button');

    $page->assertMissing('@sidebar-menu-email')
        ->assertVisible('@sidebar-menu-avatar')
        ->assertSeeIn('@sidebar-menu-name', 'Ada Lovelace')
        ->assertSeeIn('@sidebar-menu-plan', "{$plan->name} · 2 channels")
        ->assertVisible('@sidebar-menu-settings')
        ->assertVisible('@sidebar-menu-billing')
        ->assertVisible('@sidebar-menu-channels')
        ->assertVisible('@sidebar-menu-manage-team')
        ->assertVisible('@logout-button');

    expect($page->script('document.querySelector(\'[data-testid="sidebar-menu-settings"]\').getAttribute("href")'))
        ->toBe(route('app.profile.edit', absolute: false))
        ->and($page->script('document.querySelector(\'[data-testid="sidebar-menu-channels"]\').getAttribute("href")'))
        ->toBe(route('app.workspace.channels', absolute: false))
        ->and($page->script('document.querySelector(\'[data-testid="sidebar-menu-billing"]\').getAttribute("href")'))
        ->toBe(route('app.billing.index', absolute: false));

    expect($page->script(<<<'JS'
        [...document.querySelectorAll('[data-testid^="sidebar-menu-section-"], [data-testid="sidebar-workspaces-trigger"], [data-testid="sidebar-menu-settings"], [data-testid="sidebar-theme-trigger"], [data-testid="sidebar-support-trigger"], [data-testid="logout-button"]')]
            .map((element) => element.dataset.testid)
    JS))->toBe([
        'sidebar-menu-section-workspace',
        'sidebar-workspaces-trigger',
        'sidebar-menu-settings',
        'sidebar-menu-section-preferences',
        'sidebar-theme-trigger',
        'sidebar-support-trigger',
        'logout-button',
    ]);

    waitForSidebarTestId($page, 'sidebar-menu-manage-team');
    $page->click('@sidebar-menu-manage-team');

    $membersPath = route('app.members', absolute: false);
    $page->script("(async () => { for (let i = 0; i < 150; i++) { if (location.pathname === '{$membersPath}') return; await new Promise((r) => setTimeout(r, 50)); } })();");

    $page->assertPathIs($membersPath)
        ->assertNoJavaScriptErrors();
});

test('account billing is hidden in the sidebar menu when self-hosted', function () {
    config(['trypost.self_hosted' => true]);

    $user = User::factory()->create();
    $user->account->update(['plan_id' => Plan::query()->where('slug', Slug::Anjo)->value('id')]);
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $this->actingAs($user);

    $page = visit(route('app.calendar'));

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->assertVisible('@sidebar-workspace-menu')
        ->click('@sidebar-workspace-menu');

    waitForSidebarTestId($page, 'logout-button');

    $page->assertVisible('@sidebar-menu-settings')
        ->assertMissing('@sidebar-menu-billing')
        ->assertVisible('@sidebar-menu-channels');

    expect(trim((string) $page->script('document.querySelector(\'[data-testid="sidebar-menu-plan"]\').textContent')))
        ->toBe('0 channels');
});

test('workspace members do not see channels or plans and billing in the sidebar menu', function () {
    config(['trypost.self_hosted' => false]);

    [
        'owner' => $owner,
        'member' => $member,
        'shared_workspaces' => [$workspace],
    ] = strandedMemberOnSharedAccount(
        sharedWorkspaces: 1,
        attachMember: true,
        setMemberCurrent: true,
    );

    $workspace->members()->updateExistingPivot($member->id, membershipPivot('member'));

    subscribeAccount($owner->account);

    $this->actingAs($member->fresh());

    $page = visit(route('app.calendar'));

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->assertVisible('@sidebar-workspace-menu')
        ->click('@sidebar-workspace-menu');

    waitForSidebarTestId($page, 'logout-button');

    $page->assertVisible('@sidebar-menu-settings')
        ->assertMissing('@sidebar-menu-billing')
        ->assertMissing('@sidebar-menu-channels')
        ->assertMissing('@sidebar-menu-manage-team')
        ->assertVisible('@logout-button');
});

test('the sidebar new button and its menu use the brand colors', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    subscribeAccount($user->account);

    $this->actingAs($user);

    $page = visit(route('app.calendar'));

    waitForSidebarTestId($page, 'sidebar-new');

    $colors = $page->script(<<<'JS'
        (() => {
            const style = getComputedStyle(document.querySelector('[data-testid="sidebar-new"]'));
            const icon = document.querySelector('[data-testid="sidebar-new"] svg');
            return [style.backgroundColor, style.color, style.borderRadius, icon ? getComputedStyle(icon).display : null];
        })()
    JS);

    expect($colors)->toBe(['rgb(109, 40, 217)', 'rgb(255, 255, 255)', '8px', 'none']);

    $page->click('@sidebar-new');
    waitForSidebarTestId($page, 'sidebar-new-idea');

    $menuColors = $page->script(<<<'JS'
        (async () => {
            for (let i = 0; i < 60; i++) {
                const post = document.querySelector('[data-testid="sidebar-new-post"] span');
                const idea = document.querySelector('[data-testid="sidebar-new-idea"] span');
                if (post && idea) {
                    return [getComputedStyle(post).backgroundColor, getComputedStyle(idea).backgroundColor];
                }
                await new Promise((r) => setTimeout(r, 50));
            }
            return null;
        })()
    JS);

    expect($menuColors)->toBe(['rgb(221, 214, 254)', 'rgb(237, 233, 254)']);

    $page->assertNoJavaScriptErrors();
});

test('workspaces without a logo use the brand colors in the workspace menu', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
        'name' => 'Acme',
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    subscribeAccount($user->account);

    $this->actingAs($user);

    $page = visit(route('app.calendar'));

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $colors = $page->script(<<<JS
        (async () => {
            const wait = (ms) => new Promise((r) => setTimeout(r, ms));
            document.querySelector('[data-testid="sidebar-workspace-menu"]').click();
            await wait(400);
            const trigger = document.querySelector('[data-testid="sidebar-workspaces-trigger"]');
            trigger.dispatchEvent(new PointerEvent('pointermove', { bubbles: true }));
            trigger.click();
            for (let i = 0; i < 60; i++) {
                const fallback = document.querySelector('[data-testid="sidebar-workspace-{$workspace->id}"] [data-slot="avatar"] > div');
                if (fallback) {
                    const style = getComputedStyle(fallback);
                    return [style.backgroundColor, style.color];
                }
                await wait(50);
            }
            return null;
        })()
    JS);

    expect($colors)->toBe(['rgb(237, 233, 254)', 'rgb(109, 40, 217)']);

    $page->assertNoJavaScriptErrors();
});

test('the main sidebar navigation is ordered and the logo is the vector mark with the wordmark', function () {
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    $this->actingAs($user);

    $page = visit(route('app.posts.index'))->resize(1280, 900);
    waitForSidebarTestId($page, 'sidebar-logo');

    $paths = array_map(
        fn (string $url): string => (string) parse_url($url, PHP_URL_PATH),
        [route('app.create.ideas.index'), route('app.posts.index'), route('app.insights'), route('app.repurposes.index')],
    );

    expect($page->script(<<<'JS'
        Array.from(document.querySelectorAll('[data-testid^="nav-"]')).map((link) => new URL(link.href).pathname)
    JS))->toBe($paths);

    expect($page->script(<<<'JS'
        (() => {
            const logo = document.querySelector('[data-testid="sidebar-logo"]');
            const visible = Array.from(logo.querySelectorAll('[data-testid="app-logo"]')).filter((element) => element.getBoundingClientRect().width > 0);
            return {
                images: logo.querySelectorAll('img').length,
                visible: visible.length,
                text: visible[0]?.textContent.trim(),
                mark: visible[0]?.querySelector('svg') !== null,
            };
        })()
    JS))->toMatchArray([
        'images' => 0,
        'visible' => 1,
        'text' => 'trypost.it',
        'mark' => true,
    ])
        ->and($page->script("getComputedStyle(document.querySelector('[data-testid=\"sidebar-logo\"] [data-testid=\"app-logo\"]')).fontFamily"))->toContain('Roboto Slab');

    $page->assertNoJavaScriptErrors();
});

test('the sidebar menu opens right to left for a right-to-left language', function () {
    $user = User::factory()->create(['locale' => Locale::Arabic]);
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);
    subscribeAccount($user->account);
    $this->actingAs($user);

    $page = visit(route('app.calendar'));
    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->click('@sidebar-workspace-menu');
    waitForSidebarTestId($page, 'logout-button');

    expect($page->script('document.querySelector(\'[data-testid="logout-button"]\').closest(\'[role="menu"]\').getAttribute("dir")'))
        ->toBe('rtl');

    $page->assertNoJavaScriptErrors();
});

test('sidebar menu keeps log out in place in both sidebar states on a short screen', function () {
    $this->actingAs(sidebarTestUser());

    // Desktop largo o bastante para o rail de ícones existir (>768px) mas baixo,
    // que é o caso em que o menu estourava e o sair ia para fora da tela.
    $page = visit(route('app.calendar'))->resize(1024, 640);

    $page->wait(1);

    waitForSidebarTestId($page, 'sidebar-ear-toggle');

    // Sem o rail de ícones não existe o estado recolhido: o teste não teria o
    // que verificar, então exige o viewport desktop em vez de passar calado.
    expect($page->script(<<<'JS'
        (() => {
            const toggle = document.querySelector('[data-testid="sidebar-ear-toggle"]');

            return Boolean(toggle && toggle.getBoundingClientRect().height > 0);
        })()
    JS))->toBeTrue();

    $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');

            if (sidebar?.dataset.state !== 'collapsed') {
                document.querySelector('[data-testid="sidebar-ear-toggle"]')?.click();
            }
        })()
    JS);

    $page->wait(1);

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->assertVisible('@sidebar-workspace-menu')
        ->click('@sidebar-workspace-menu');

    waitForSidebarTestId($page, 'logout-button');

    $page->wait(1);

    $collapsedMenu = $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');
            const menu = document.querySelector('[data-slot="dropdown-menu-content"]');
            const logout = document.querySelector('[data-testid="logout-button"]');
            const notifications = document.querySelector('[data-testid="sidebar-menu-notifications"]');
            const menuRect = menu?.getBoundingClientRect();
            const logoutRect = logout?.getBoundingClientRect();
            const notificationsRect = notifications?.getBoundingClientRect();

            return {
                state: sidebar?.dataset.state ?? null,
                innerHeight: window.innerHeight,
                menuTop: menuRect?.top ?? null,
                menuBottom: menuRect?.bottom ?? null,
                logoutTop: logoutRect?.top ?? null,
                logoutBottom: logoutRect?.bottom ?? null,
                notificationsTop: notificationsRect?.top ?? null,
                logoutOffset: menuRect && logoutRect
                    ? logoutRect.top - menuRect.top
                    : null,
            };
        })()
    JS);

    expect($collapsedMenu['state'])->toBe('collapsed');
    expect($collapsedMenu['menuTop'])->not->toBeNull();
    expect($collapsedMenu['menuBottom'])->not->toBeNull();
    expect($collapsedMenu['logoutTop'])->not->toBeNull();
    expect($collapsedMenu['logoutBottom'])->not->toBeNull();
    expect($collapsedMenu['logoutOffset'])->not->toBeNull();
    expect($collapsedMenu['menuTop'])->toBeGreaterThanOrEqual(0);
    expect($collapsedMenu['menuBottom'])->toBeLessThanOrEqual($collapsedMenu['innerHeight']);
    expect($collapsedMenu['logoutTop'])->toBeGreaterThanOrEqual(0);
    expect($collapsedMenu['logoutBottom'])->toBeLessThanOrEqual($collapsedMenu['innerHeight']);

    if ($collapsedMenu['notificationsTop'] !== null) {
        expect($collapsedMenu['logoutBottom'] <= $collapsedMenu['notificationsTop'])
            ->toBeTrue(
                'sair deveria ficar acima das notificações (logoutBottom='
                .$collapsedMenu['logoutBottom']
                .', notificationsTop='
                .$collapsedMenu['notificationsTop']
                .', logoutOffset='
                .$collapsedMenu['logoutOffset'].')',
            );
    }

    // Estado expandido: a página é recarregada para não depender de fechar o
    // menu (aberto ele é modal e bloqueia o toggle).
    $page = visit(route('app.calendar'))->resize(1024, 640);

    $page->wait(1);

    waitForSidebarTestId($page, 'sidebar-ear-toggle');

    $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');

            if (sidebar?.dataset.state !== 'expanded') {
                document.querySelector('[data-testid="sidebar-ear-toggle"]')?.click();
            }
        })()
    JS);

    $page->wait(1);

    waitForSidebarTestId($page, 'sidebar-workspace-menu');

    $page->click('@sidebar-workspace-menu');

    waitForSidebarTestId($page, 'logout-button');

    $page->wait(1);

    $expandedMenu = $page->script(<<<'JS'
        (() => {
            const sidebar = document.querySelector('[data-slot="sidebar"]');
            const menu = document.querySelector('[data-slot="dropdown-menu-content"]');
            const logout = document.querySelector('[data-testid="logout-button"]');
            const menuRect = menu?.getBoundingClientRect();
            const logoutRect = logout?.getBoundingClientRect();

            return {
                state: sidebar?.dataset.state ?? null,
                logoutOffset: menuRect && logoutRect
                    ? logoutRect.top - menuRect.top
                    : null,
            };
        })()
    JS);

    expect($expandedMenu['state'])->toBe('expanded');
    expect($expandedMenu['logoutOffset'])->not->toBeNull();
    expect(abs($expandedMenu['logoutOffset'] - $collapsedMenu['logoutOffset']))
        ->toBeLessThanOrEqual(1);

    $page->assertNoJavaScriptErrors();
});

test('mobile workspace menu scrolls internally without clipping its actions', function (int $width, int $height) {
    $this->actingAs(sidebarTestUser());

    $page = visit(route('app.calendar'))->resize($width, $height);
    waitForSidebarTestId($page, 'mobile-sidebar-toggle');
    $page->click('@mobile-sidebar-toggle');
    waitForSidebarTestId($page, 'sidebar-workspace-menu');
    $page->click('@sidebar-workspace-menu');
    waitForSidebarTestId($page, 'logout-button');

    $layout = $page->script(<<<'JS'
        (() => {
            const menu = document.querySelector('[data-slot="dropdown-menu-content"]');
            const logout = document.querySelector('[data-testid="logout-button"]');
            const menuRect = menu?.getBoundingClientRect();
            const logoutRect = logout?.getBoundingClientRect();

            return {
                menuFits: Boolean(menuRect && menuRect.top >= 0 && menuRect.bottom <= innerHeight),
                logoutFits: Boolean(logoutRect && logoutRect.top >= 0 && logoutRect.bottom <= innerHeight),
                scrollable: menu ? getComputedStyle(menu).overflowY === 'auto' : false,
                noHorizontalOverflow: document.documentElement.scrollWidth <= innerWidth + 2,
            };
        })()
    JS);

    expect($layout)->toEqual([
        'menuFits' => true,
        'logoutFits' => true,
        'scrollable' => true,
        'noHorizontalOverflow' => true,
    ]);

    $page->assertNoJavaScriptErrors();
})->with([[390, 844], [440, 900]]);
