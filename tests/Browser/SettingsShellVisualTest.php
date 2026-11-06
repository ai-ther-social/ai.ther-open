<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;

function settingsShellVisualTestUser(): User
{
    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'user_id' => $user->id,
        'account_id' => $user->account_id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    subscribeAccount($user->account);

    return $user->fresh();
}

/**
 * A workspace admin who is not the account owner sees only Perfil and
 * Workspace in the settings hub.
 */
function settingsHubAdminNotOwner(): User
{
    $owner = settingsShellVisualTestUser();
    $workspace = $owner->currentWorkspace;

    $admin = User::factory()->create([
        'account_id' => $owner->account_id,
    ]);
    $workspace->members()->attach($admin->id, membershipPivot('admin'));
    $admin->update(['current_workspace_id' => $workspace->id]);

    return $admin->fresh();
}

function waitForSettingsShell(mixed $page): void
{
    $page->script(<<<'JS'
        (async () => {
            for (let i = 0; i < 100; i++) {
                const shell = document.querySelector('[data-testid="settings-page-shell"]');
                const content = document.querySelector('[data-testid="settings-page-content"]');

                if (shell?.getBoundingClientRect().height > 0 && content?.getBoundingClientRect().height > 0) return;

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

test('settings shell remains contained and navigable on mobile and desktop', function () {
    $this->actingAs(settingsShellVisualTestUser());

    $page = visit(route('app.workspace.settings'))->resize(390, 844);

    waitForSettingsShell($page);

    $page->assertVisible('@settings-page-shell')
        ->assertVisible('@settings-tabs-shell')
        ->assertVisible('@settings-page-content')
        ->assertVisible('@settings-tab-workspace')
        ->assertVisible('@settings-tab-brand')
        ->assertVisible('@settings-tabs-scroll-hint');

    $mobile = $page->script(<<<'JS'
        (() => {
            const shell = document.querySelector('[data-testid="settings-page-shell"]');
            const content = document.querySelector('[data-testid="settings-page-content"]');
            const tabs = document.querySelector('[data-testid="settings-tabs-shell"] [role="tablist"]');
            const tabButtons = Array.from(tabs?.querySelectorAll('[role="tab"]') ?? []);
            const shellRect = shell?.getBoundingClientRect();
            const contentRect = content?.getBoundingClientRect();

            return {
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                shellContained: Boolean(shellRect && shellRect.left >= 0 && shellRect.right <= window.innerWidth),
                contentContained: Boolean(contentRect && contentRect.left >= 0 && contentRect.right <= window.innerWidth),
                tabsScrollable: Boolean(tabs && tabs.scrollWidth > tabs.clientWidth),
                tabsContained: tabButtons.every((tab) => tab.scrollWidth <= tab.clientWidth),
            };
        })()
    JS);

    expect($mobile['overflow'])->toBeLessThanOrEqual(2);
    expect($mobile['shellContained'])->toBeTrue();
    expect($mobile['contentContained'])->toBeTrue();
    expect($mobile['tabsScrollable'])->toBeTrue();
    expect($mobile['tabsContained'])->toBeTrue();

    $page->click('@settings-tab-brand')
        ->wait(1)
        ->assertPathIs('/app/settings/workspace/brand');

    waitForSettingsShell($page);

    $page->resize(1440, 900);

    $desktop = $page->script(<<<'JS'
        (() => {
            const shell = document.querySelector('[data-testid="settings-page-shell"]');
            const content = document.querySelector('[data-testid="settings-page-content"]');
            const shellRect = shell?.getBoundingClientRect();
            const contentRect = content?.getBoundingClientRect();
            const tabs = document.querySelector('[data-testid="settings-tabs-list"]');
            const tabWidths = Array.from(tabs?.querySelectorAll('[role="tab"]') ?? [])
                .map((tab) => tab.getBoundingClientRect().width);

            return {
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                shellWidth: Math.round(shellRect?.width ?? 0),
                aligned: Boolean(shellRect && contentRect && Math.abs(shellRect.left - contentRect.left) <= 40),
                tabsFit: Boolean(tabs && tabs.scrollWidth <= tabs.clientWidth + 1),
                tabWidthSpread: tabWidths.length > 0
                    ? Math.max(...tabWidths) - Math.min(...tabWidths)
                    : null,
            };
        })()
    JS);

    expect($desktop['overflow'])->toBeLessThanOrEqual(2);
    expect($desktop['shellWidth'])->toBeGreaterThanOrEqual(900)->toBeLessThanOrEqual(1100);
    expect($desktop['aligned'])->toBeTrue();
    expect($desktop['tabsFit'])->toBeTrue();
    expect($desktop['tabWidthSpread'])->not->toBeNull();
    expect($desktop['tabWidthSpread'])->toBeLessThanOrEqual(1);

    $page->assertNoJavaScriptErrors();
});

/**
 * The account page and the MCP page are the two settings screens that drifted
 * from the shared shell: the account tabs were pinned to a five-column grid
 * even when the page had three tabs (leaving two empty columns), and MCP kept
 * a `max-w-3xl` column inside the wider shell, leaving a blank white strip on
 * the right of its content card. Measure the content box directly so the test
 * fails on either regression instead of only checking that the page renders.
 */
function settingsShellLayoutMetrics(mixed $page): array
{
    return $page->script(<<<'JS'
        (() => {
            const rect = (element) => {
                if (!element) return null;

                const box = element.getBoundingClientRect();

                return {
                    left: Math.round(box.left),
                    right: Math.round(box.right),
                    width: Math.round(box.width),
                    height: Math.round(box.height),
                };
            };

            const shell = document.querySelector('[data-testid="settings-page-shell"]');
            const content = document.querySelector('[data-testid="settings-page-content"]');
            const tabsList = document.querySelector('[data-testid="settings-tabs-list"]');
            const shellRect = shell?.getBoundingClientRect();
            const contentRect = content?.getBoundingClientRect();
            const contentStyle = content ? getComputedStyle(content) : null;
            const inner = content?.firstElementChild;

            let innerFillLeft = null;
            let innerFillRight = null;

            if (content && contentRect && contentStyle && inner) {
                const innerRect = inner.getBoundingClientRect();
                const innerBoxLeft = contentRect.left + content.clientLeft + parseFloat(contentStyle.paddingLeft);
                const innerBoxRight = contentRect.left + content.clientLeft + content.clientWidth - parseFloat(contentStyle.paddingRight);

                innerFillLeft = Math.round(Math.abs(innerRect.left - innerBoxLeft));
                innerFillRight = Math.round(Math.abs(innerBoxRight - innerRect.right));
            }

            const tabs = Array.from(tabsList?.querySelectorAll('[role="tab"]') ?? []);
            const tabsRect = tabsList?.getBoundingClientRect();
            const tabWidths = tabs.map((tab) => tab.getBoundingClientRect().width);
            const tabPadding = tabsList ? parseFloat(getComputedStyle(tabsList).paddingLeft) : 0;
            const firstTab = tabs[0]?.getBoundingClientRect();
            const lastTab = tabs.at(-1)?.getBoundingClientRect();

            return {
                overflow: document.documentElement.scrollWidth - window.innerWidth,
                contained: Boolean(shellRect && shellRect.left >= -1 && shellRect.right <= window.innerWidth + 1),
                shell: rect(shell),
                content: rect(content),
                inner: rect(inner),
                innerFillLeft,
                innerFillRight,
                tabCount: tabs.length,
                tabLeftGap: firstTab && tabsRect ? Math.round(firstTab.left - (tabsRect.left + tabPadding)) : null,
                tabRightGap: lastTab && tabsRect ? Math.round((tabsRect.right - tabPadding) - lastTab.right) : null,
                tabWidthSpread: tabWidths.length > 0 ? Math.max(...tabWidths) - Math.min(...tabWidths) : null,
            };
        })()
    JS);
}

test('account and MCP keep the shared settings width on desktop and mobile', function () {
    $this->actingAs(settingsShellVisualTestUser());

    $page = visit(route('app.account.edit'))->resize(1440, 900);

    waitForSettingsShell($page);

    $page->assertVisible('@settings-page-shell')
        ->assertVisible('@settings-tabs-shell')
        ->assertVisible('@settings-page-content')
        ->assertVisible('@settings-tab-account')
        ->assertVisible('@settings-tab-usage')
        ->assertVisible('@settings-tab-billing');

    $account = settingsShellLayoutMetrics($page);

    expect($account['tabCount'])->toBe(3)
        ->and($account['tabLeftGap'])->toBeLessThanOrEqual(8)
        ->and($account['tabRightGap'])->toBeLessThanOrEqual(8)
        ->and($account['tabWidthSpread'])->toBeLessThanOrEqual(1)
        ->and($account['innerFillLeft'])->toBeLessThanOrEqual(2)
        ->and($account['innerFillRight'])->toBeLessThanOrEqual(2)
        ->and($account['overflow'])->toBeLessThanOrEqual(2)
        ->and($account['contained'])->toBeTrue();

    $page->navigate(route('app.mcp.index'))->wait(1);

    waitForSettingsShell($page);

    $page->assertVisible('@settings-tab-mcp');

    $mcp = settingsShellLayoutMetrics($page);

    expect($mcp['tabCount'])->toBe(5)
        ->and($mcp['tabLeftGap'])->toBeLessThanOrEqual(8)
        ->and($mcp['tabRightGap'])->toBeLessThanOrEqual(8)
        ->and($mcp['tabWidthSpread'])->toBeLessThanOrEqual(1)
        ->and($mcp['innerFillLeft'])->toBeLessThanOrEqual(2)
        ->and($mcp['innerFillRight'])->toBeLessThanOrEqual(2)
        ->and($mcp['overflow'])->toBeLessThanOrEqual(2)
        ->and($mcp['contained'])->toBeTrue();

    $page->resize(390, 844)->navigate(route('app.account.edit'))->wait(1);

    waitForSettingsShell($page);

    $accountMobile = settingsShellLayoutMetrics($page);

    expect($accountMobile['tabCount'])->toBe(3)
        ->and($accountMobile['innerFillLeft'])->toBeLessThanOrEqual(2)
        ->and($accountMobile['innerFillRight'])->toBeLessThanOrEqual(2)
        ->and($accountMobile['overflow'])->toBeLessThanOrEqual(2)
        ->and($accountMobile['contained'])->toBeTrue();

    $page->navigate(route('app.mcp.index'))->wait(1);

    waitForSettingsShell($page);

    $mcpMobile = settingsShellLayoutMetrics($page);

    expect($mcpMobile['tabCount'])->toBe(5)
        ->and($mcpMobile['innerFillLeft'])->toBeLessThanOrEqual(2)
        ->and($mcpMobile['innerFillRight'])->toBeLessThanOrEqual(2)
        ->and($mcpMobile['overflow'])->toBeLessThanOrEqual(2)
        ->and($mcpMobile['contained'])->toBeTrue();

    $page->click('@mcp-advanced-client-cursor')->wait(1);

    $codeBlock = $page->script(<<<'JS'
        (() => {
            const pre = document.querySelector('[data-testid="mcp-config-cursor"]');
            const content = document.querySelector('[data-testid="settings-page-content"]');
            const contentRect = content.getBoundingClientRect();
            const preRect = pre.getBoundingClientRect();
            const paddingRight = parseFloat(getComputedStyle(content).paddingRight);

            return {
                preRight: Math.round(preRect.right),
                innerRight: Math.round(contentRect.right - paddingRight),
                scrollable: pre.scrollWidth > pre.clientWidth + 1,
            };
        })()
    JS);

    expect($codeBlock['preRight'])->toBeLessThanOrEqual($codeBlock['innerRight'] + 1)
        ->and($codeBlock['scrollable'])->toBeTrue();

    $page->assertNoJavaScriptErrors();
});

test('settings hub fills its grid with the cards the role can see', function () {
    $this->actingAs(settingsHubAdminNotOwner());

    $page = visit(route('app.settings'))->resize(1440, 900);
    $page->wait(1);

    $layout = $page->script(<<<'JS'
        (() => {
            const grid = document.querySelector('main .grid');
            const cards = Array.from(grid?.querySelectorAll(':scope > a') ?? []);
            const gridRect = grid?.getBoundingClientRect();
            const lastRect = cards.at(-1)?.getBoundingClientRect();

            return {
                cards: cards.length,
                rightGap: gridRect && lastRect ? Math.round(gridRect.right - lastRect.right) : null,
                overflow: document.documentElement.scrollWidth - window.innerWidth,
            };
        })()
    JS);

    expect($layout['cards'])->toBe(2)
        ->and($layout['rightGap'])->not->toBeNull()
        ->and($layout['rightGap'])->toBeLessThanOrEqual(1)
        ->and($layout['overflow'])->toBeLessThanOrEqual(2);

    $page->assertNoJavaScriptErrors();
});

test('authentication shows an empty state when sessions are not tracked', function () {
    $this->actingAs(settingsShellVisualTestUser());

    $page = visit(route('app.authentication.edit'));

    waitForSettingsShell($page);

    $page->assertVisible('@sessions-empty')
        ->assertMissing('[data-test="session-row"]')
        ->assertNoJavaScriptErrors();
});
