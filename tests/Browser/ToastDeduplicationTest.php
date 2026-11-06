<?php

declare(strict_types=1);

use App\Models\Post;
use App\Models\User;
use App\Models\Workspace;

function waitForToastElement(mixed $page, string $selector): void
{
    $encodedSelector = json_encode($selector, JSON_THROW_ON_ERROR);

    $page->script(<<<JS
        (async () => {
            const selector = {$encodedSelector};

            for (let attempt = 0; attempt < 200; attempt++) {
                const element = document.querySelector(selector);

                if (element && element.getBoundingClientRect().height > 0) return;

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

function enterDisplayedDeleteKeyword(mixed $page): void
{
    $page->script(<<<'JS'
        (() => {
            const keyword = document.querySelector('[data-testid="confirm-delete-keyword"]')
                ?.childNodes[0]
                ?.textContent
                ?.trim();
            const input = document.querySelector('[data-testid="confirm-delete-input"]');

            if (!keyword || !(input instanceof HTMLInputElement)) return;

            const valueSetter = Object.getOwnPropertyDescriptor(
                HTMLInputElement.prototype,
                'value',
            )?.set;

            valueSetter?.call(input, keyword);
            input.dispatchEvent(new Event('input', { bubbles: true }));
        })();
    JS);

    $page->script(<<<'JS'
        (async () => {
            for (let attempt = 0; attempt < 200; attempt++) {
                const button = document.querySelector('[data-testid="confirm-delete-submit"]');

                if (button instanceof HTMLButtonElement && !button.disabled) return;

                await new Promise((resolve) => setTimeout(resolve, 50));
            }
        })();
    JS);
}

test('a post deletion flash renders exactly one toast', function (): void {
    config(['trypost.self_hosted' => true]);

    $user = User::factory()->create();
    $workspace = Workspace::factory()->create([
        'account_id' => $user->account_id,
        'user_id' => $user->id,
    ]);
    $workspace->members()->attach($user->id, membershipPivot('member'));
    $user->update(['current_workspace_id' => $workspace->id]);

    $post = Post::factory()->create([
        'workspace_id' => $workspace->id,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user);

    $page = visit(route('app.posts.edit', $post));

    waitForToastElement($page, '[data-testid="post-delete-trigger"]');
    $page->click('@post-delete-trigger');

    waitForToastElement($page, '[data-testid="confirm-delete-input"]');
    enterDisplayedDeleteKeyword($page);
    $page->click('@confirm-delete-submit');

    waitForToastElement($page, '[data-sonner-toast]');

    $page
        ->assertPathIs('/app/posts')
        ->assertSee('Post deleted successfully!')
        ->assertScript(
            'document.querySelectorAll(\'[data-sonner-toaster]\').length',
            1,
        )
        ->assertScript(
            'Array.from(document.querySelectorAll(\'[data-sonner-toast] [data-title]\')).filter((element) => element.textContent === \'Post deleted successfully!\').length',
            1,
        )
        ->assertNoJavaScriptErrors();

    expect(Post::query()->find($post->id))->toBeNull();
});
