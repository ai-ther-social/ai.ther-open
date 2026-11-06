<?php

declare(strict_types=1);

/**
 * The supervisord programs inherit `user=root` from the `[supervisord]` block
 * unless each one names its own user, and the artisan programs write to
 * `storage/`. Laravel creates `storage/logs/laravel.log` with the owner of
 * whoever writes first, so a root-run Horizon or scheduler leaves the file
 * owned by root; php-fpm then serves as www-data and gets `Permission denied`
 * on every attempt to log — which turns every request that logs into an
 * HTTP 500.
 *
 * That is exactly what happened in production on 2026-10-15: the scheduler
 * logged at midnight, the Woovi webhook controller's own Log::info() blew up
 * with a 500, and a paying customer's charge would never have been fulfilled.
 * Nothing in the app reported it — the exception handler could not log either.
 *
 * So: the user that runs the artisan programs must be the user that owns
 * `storage`.
 */

/**
 * @return array<string, array<string, string>>
 */
$supervisorPrograms = function (string $file): array {
    $programs = [];
    $current = null;

    foreach (file(base_path($file), FILE_IGNORE_NEW_LINES) as $line) {
        $line = trim($line);

        if (preg_match('/^\[program:(?<name>[^\]]+)\]$/', $line, $matches) === 1) {
            $current = $matches['name'];
            $programs[$current] = [];

            continue;
        }

        if ($current !== null && str_starts_with($line, '[')) {
            $current = null;
        }

        if ($current !== null && preg_match('/^(?<key>command|user)=(?<value>.*)$/', $line, $matches) === 1) {
            $programs[$current][$matches['key']] = trim($matches['value']);
        }
    }

    return $programs;
};

test('every artisan program runs as the user that owns storage', function (string $file, string $owner, string $chown) use ($supervisorPrograms) {
    // The invariant only holds if the entrypoint still hands `storage` to that
    // same user; if the chown changes, this assertion is what notices.
    expect(file_get_contents(base_path('docker/entrypoint.sh')))->toContain($chown);

    $programs = $supervisorPrograms($file);

    $artisan = array_filter(
        $programs,
        fn (array $program): bool => str_contains($program['command'] ?? '', 'artisan'),
    );

    // Guard the guard: if the programs get renamed the loop below would pass
    // vacuously and this test would stop protecting anything.
    expect(array_keys($artisan))->toEqualCanonicalizing(['reverb', 'horizon', 'scheduler']);

    foreach ($artisan as $name => $program) {
        expect($program['user'] ?? null)
            ->toBe($owner, "supervisord program [{$name}] must run as {$owner} in {$file}");
    }
})->with([
    'production' => [
        'docker/supervisord.prod.conf',
        'www-data',
        'chown -R www-data:www-data storage bootstrap/cache',
    ],
    'dev' => [
        'docker/supervisord.dev.conf',
        'app',
        'chown -R "${APP_UID}:${APP_GID}" storage bootstrap/cache',
    ],
]);

test('the dev vite program does not write to the bind mount as root', function () use ($supervisorPrograms) {
    expect($supervisorPrograms('docker/supervisord.dev.conf')['vite']['user'] ?? null)->toBe('app');
});
