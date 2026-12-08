<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

test('user-facing frontend, views, and language files contain no legacy TryPost URLs or brand text', function () {
    $violations = [];

    $scanDirectories = [
        resource_path('js'),
        resource_path('views'),
        lang_path(),
    ];

    $forbiddenUrlPattern = '/trypostit|trypost\.it|trypost\.com/i';
    $forbiddenBrandPattern = '/\bTryPost\b/';

    $technicalAllowlistPatterns = [
        '/^\s*(\*|\/\*|\/\/)/',
        '/post\.origin\s*===\s*[\'"]trypost[\'"]/',
        '/create\.templates\.by_trypost/',
        '/trypost:\$\{userId\}|trypost\.emoji\.recents|trypost:instagram:|trypost:composer:|trypost\.command-palette\.recent|trypost\.media-source-popup/',
        '/^\s*TryPost:\s*[\'"]trypost[\'"],?\s*$/',
    ];

    foreach ($scanDirectories as $directory) {
        if (! File::isDirectory($directory)) {
            continue;
        }

        foreach (File::allFiles($directory) as $file) {
            $extension = $file->getExtension();

            if (! in_array($extension, ['vue', 'ts', 'js', 'php'], true)) {
                continue;
            }

            $relativePath = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];

            foreach ($lines as $index => $line) {
                $lineNumber = $index + 1;
                $subject = $line;

                // For PHP translation files, only inspect the translated value after `=>`,
                // preserving legacy array keys such as `by_trypost` and `published_via_trypost`.
                if (str_starts_with($relativePath, 'lang/') && str_contains($line, '=>')) {
                    [, $subject] = explode('=>', $line, 2);
                }

                $isAllowlisted = collect($technicalAllowlistPatterns)->contains(
                    fn (string $pattern): bool => preg_match($pattern, $line) === 1,
                );

                if ($isAllowlisted) {
                    continue;
                }

                if (preg_match($forbiddenUrlPattern, $subject) === 1 || preg_match($forbiddenBrandPattern, $subject) === 1) {
                    $violations[] = "{$relativePath}:{$lineNumber}: ".trim($line);
                }
            }
        }
    }

    expect($violations)->toBe([], "Found legacy TryPost user-facing references:\n".implode("\n", $violations));
});

test('what\'s new changelog entries contain no legacy TryPost brand text or URLs', function () {
    $legacyBrandPattern = '/trypostit|trypost/i';
    $violations = [];

    foreach (File::directories(resource_path('changelog')) as $folder) {
        $relativeFolder = str_replace(base_path().DIRECTORY_SEPARATOR, '', $folder);

        if (preg_match($legacyBrandPattern, File::basename($folder)) === 1) {
            $violations[] = "{$relativeFolder}: folder name";
        }

        foreach (File::lines("{$folder}/entry.md") as $index => $line) {
            if (preg_match($legacyBrandPattern, $line) === 1) {
                $violations[] = "{$relativeFolder}/entry.md:".($index + 1).': '.trim($line);
            }
        }
    }

    expect($violations)->toBe([], "Found legacy TryPost references in What's New:\n".implode("\n", $violations));
});
