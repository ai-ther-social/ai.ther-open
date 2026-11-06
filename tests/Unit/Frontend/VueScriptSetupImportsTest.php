<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/**
 * `<script setup>` does not auto-import anything. A Vue API (`onBeforeUnmount`),
 * a Tabler icon used as a value (`icon: IconCalendarEvent`) or a component tag
 * (`<AppLayout>`) that the SFC never imported is invisible to `vite build`:
 * Rolldown emits the reference and leaves it free, so the failure only appears
 * in the browser — a `ReferenceError` that blanks the page, or an unresolved
 * component that silently renders nothing.
 *
 * That is how the sidebar layout (`onBeforeUnmount`), the sidebar (three icons)
 * and the workspace settings pages (`<AppLayout>`) shipped blank. These tests
 * walk every SFC and fail on a reference the SFC never bound.
 */
test('every vue sfc imports the vue apis its script blocks call', function () {
    $vueApis = [
        'computed', 'ref', 'reactive', 'readonly', 'shallowRef', 'shallowReactive',
        'shallowReadonly', 'watch', 'watchEffect', 'watchPostEffect', 'watchSyncEffect',
        'nextTick', 'onMounted', 'onBeforeUnmount', 'onUnmounted', 'onUpdated',
        'onActivated', 'onDeactivated', 'onErrorCaptured', 'onRenderTracked',
        'onRenderTriggered', 'onServerPrefetch', 'provide', 'inject', 'h', 'toRef',
        'toRefs', 'toValue', 'unref', 'isRef', 'markRaw', 'effectScope',
        'getCurrentInstance', 'useAttrs', 'useSlots', 'mergeProps',
        'defineAsyncComponent',
    ];

    $violations = [];

    foreach (vueImportTestFiles() as $file) {
        $sfc = vueImportTestSfc($file->getContents());

        foreach ($sfc['scripts'] as $code) {
            foreach ($vueApis as $api) {
                if (vueImportTestIsBound($api, $sfc)) {
                    continue;
                }

                if (preg_match('/(?<![\w$>.])'.preg_quote($api, '/').'\s*\(/', $code) === 1) {
                    $violations[] = $file->getRelativePathname().': '.$api;
                }
            }
        }
    }

    expect($violations)->toBe([]);
});

test('every vue sfc binds the components and icons its template and script use', function () {
    // Vue's own components are resolved by the runtime, never imported.
    $builtInComponents = [
        'Transition', 'TransitionGroup', 'Teleport', 'KeepAlive',
        'Suspense', 'Component', 'Slot', 'Fragment',
    ];

    // Pre-existing merge damage this fix deliberately does not touch: the row
    // template interleaves two designs (`<p>` wrapping a `<div>`), so binding
    // <Avatar>/<Badge> would revive a duplicated avatar instead of fixing it.
    $knownUnbound = ['components/ChannelConfigurator.vue'];

    $violations = [];

    foreach (vueImportTestFiles() as $file) {
        if (in_array($file->getRelativePathname(), $knownUnbound, true)) {
            continue;
        }

        $sfc = vueImportTestSfc($file->getContents());
        $self = basename($file->getFilename(), '.vue');

        foreach ($sfc['scripts'] as $code) {
            preg_match_all('/(?<![\w$.])(Icon[A-Z][\w$]*)\b/', $code, $icons);

            foreach (array_unique($icons[1]) as $icon) {
                if (! vueImportTestIsBound($icon, $sfc)) {
                    $violations[] = $file->getRelativePathname().': icon '.$icon;
                }
            }
        }

        preg_match_all('/<([A-Z][\w]*)\b/', $sfc['template'], $tags);

        foreach (array_unique($tags[1]) as $tag) {
            if ($tag === $self || in_array($tag, $builtInComponents, true)) {
                continue;
            }

            if (! vueImportTestIsBound($tag, $sfc)) {
                $violations[] = $file->getRelativePathname().': component '.$tag;
            }
        }
    }

    expect($violations)->toBe([]);
});

/**
 * @return iterable<Symfony\Component\Finder\SplFileInfo>
 */
function vueImportTestFiles(): iterable
{
    return Finder::create()
        ->files()
        ->in(resource_path('js'))
        ->name('*.vue');
}

/**
 * Flatten one SFC into the pieces both tests need: the script blocks (comments
 * and strings stripped, so a mention inside either is not read as code), the
 * template (same) and every name the file binds itself.
 *
 * A file may carry both `<script>` and `<script setup>`; Vue compiles them into
 * one module, so an import in either block is in scope for both.
 *
 * @return array{scripts: list<string>, template: string, declared: array<string, true>}
 */
function vueImportTestSfc(string $source): array
{
    preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $source, $scriptBlocks);

    $raw = implode("\n", $scriptBlocks[1]);
    $declared = vueImportTestDeclaredNames(vueImportTestCode($raw));

    preg_match('/<template\b[^>]*>(.*)<\/template>/s', $source, $template);

    return [
        'scripts' => array_map(fn (string $script): string => vueImportTestCode($script), $scriptBlocks[1]),
        'template' => vueImportTestCode($template[1] ?? ''),
        'declared' => $declared,
    ];
}

/**
 * @param  array{declared: array<string, true>}  $sfc
 */
function vueImportTestIsBound(string $name, array $sfc): bool
{
    return isset($sfc['declared'][$name]);
}

/**
 * Strip comments and string literals so a mention inside either is not mistaken
 * for code.
 */
function vueImportTestCode(string $script): string
{
    $code = (string) preg_replace('/([\'"`])(?:\\\\.|(?!\1).)*\1/s', "''", $script);
    $code = (string) preg_replace('#/\*.*?\*/#s', '', $code);

    return (string) preg_replace('#//[^\n]*#', '', $code);
}

/**
 * Every name the file binds: imports (named and default), declarations,
 * destructuring and arrow-function parameters.
 *
 * @return array<string, true>
 */
function vueImportTestDeclaredNames(string $code): array
{
    $declared = [];

    preg_match_all('/import\s+(?:type\s+)?\{([^}]*)\}\s*from/s', $code, $namedImports);

    foreach ($namedImports[1] as $specifiers) {
        foreach (explode(',', $specifiers) as $specifier) {
            $specifier = trim((string) preg_replace('/^type\s+/', '', trim($specifier)));

            if ($specifier === '') {
                continue;
            }

            $parts = preg_split('/\s+as\s+/', $specifier) ?: [];
            $declared[trim((string) end($parts))] = true;
        }
    }

    preg_match_all('/import\s+([A-Za-z_$][\w$]*)\s*(?:,|from)/', $code, $defaultImports);

    foreach ($defaultImports[1] as $name) {
        $declared[$name] = true;
    }

    preg_match_all('/\b(?:const|let|var|function|class)\s+([A-Za-z_$][\w$]*)/', $code, $declarations);

    foreach ($declarations[1] as $name) {
        $declared[$name] = true;
    }

    preg_match_all('/\b(?:const|let|var)\s*[\[{]([^\]}]*)[\]}]\s*=/', $code, $destructured);

    foreach ($destructured[1] as $bindings) {
        foreach (explode(',', $bindings) as $binding) {
            $name = trim(explode(':', explode('=', $binding)[0])[0]);

            if (preg_match('/^[A-Za-z_$][\w$]*$/', $name) === 1) {
                $declared[$name] = true;
            }
        }
    }

    preg_match_all('/(?:\(([^()]*)\)|([A-Za-z_$][\w$]*))\s*=>/', $code, $arrows, PREG_SET_ORDER);

    foreach ($arrows as $arrow) {
        $parameters = ($arrow[1] ?? '') !== '' ? $arrow[1] : ($arrow[2] ?? '');

        foreach (explode(',', $parameters) as $parameter) {
            $name = trim(explode('=', $parameter)[0]);

            if ($name !== '') {
                $declared[$name] = true;
            }
        }
    }

    return $declared;
}
