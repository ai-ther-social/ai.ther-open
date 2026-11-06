<?php

declare(strict_types=1);

use App\Models\User;
use App\Models\Workspace;

/**
 * `$t()` reads from the lazily-loaded php_<locale> bundle, so a page that
 * renders it into `<Head :title>` before that bundle resolves leaks the raw
 * key into the tab — `accounts.page_title` on the Social Accounts screen.
 * `resources/js/app.ts` now waits for the active language before mounting.
 */

/**
 * Wait for a JS expression to become truthy before the assertion runs; Pest
 * assertions do not auto-wait on async translation loading.
 */
function waitForBrowserScript(mixed $page, string $expression): void
{
    $page->script(<<<JS
        (async () => {
            for (let attempt = 0; attempt < 200; attempt++) {
                if ({$expression}) return;

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

function waitForDocumentTitle(mixed $page, string $title): void
{
    waitForBrowserScript(
        $page,
        'document.title === '.json_encode($title, JSON_THROW_ON_ERROR),
    );
}

function translationLeakOwner(): User
{
    $user = User::factory()->create();

    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('admin'));
    $user->update(['current_workspace_id' => $workspace->id]);

    return $user->fresh();
}

test('the accounts document title renders the translation, not the raw key', function () {
    $this->actingAs(translationLeakOwner());

    $page = visit(route('app.accounts'));

    waitForDocumentTitle($page, 'Social Accounts - ai.ther');

    $page
        ->assertScript('document.title', 'Social Accounts - ai.ther')
        ->assertScript('!document.title.includes("accounts.page_title")', true)
        ->assertScript('!document.title.includes("accounts_page_title")', true)
        ->assertNoJavaScriptErrors();
});

test('a locale missing a key reads English instead of leaking the raw key', function () {
    // `sidebar.toggle` is defined in lang/en but absent from lang/de.
    $this->withUnencryptedCookie('locale', 'de');
    $this->actingAs(translationLeakOwner());

    $page = visit(route('app.accounts'));

    waitForBrowserScript(
        $page,
        'document.documentElement.lang === "de" && [...document.querySelectorAll("[aria-label]")].some((el) => el.getAttribute("aria-label") === "Collapse or expand sidebar")',
    );

    $page
        ->assertScript('document.documentElement.lang', 'de')
        ->assertScript(
            '[...document.querySelectorAll("[aria-label]")].some((el) => el.getAttribute("aria-label") === "Collapse or expand sidebar")',
            true,
        )
        ->assertScript(
            '![...document.querySelectorAll("[aria-label]")].some((el) => el.getAttribute("aria-label") === "sidebar.toggle")',
            true,
        )
        ->assertNoJavaScriptErrors();
});
