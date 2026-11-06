<?php

declare(strict_types=1);

namespace App\Enums\Plan;

enum Slug: string
{
    case Anjo = 'anjo';
    case Querubim = 'querubim';
    case Serafim = 'serafim';

    /**
     * Kept so older databases can still hydrate an account while the launch
     * tier data migration is being deployed.
     */
    case Workspace = 'workspace';

    public function label(): string
    {
        return match ($this) {
            self::Anjo => 'Anjo',
            self::Querubim => 'Querubim',
            self::Serafim => 'Serafim',
            self::Workspace => 'Workspace',
        };
    }

    public static function default(): self
    {
        return self::Querubim;
    }

    public function isLaunchTier(): bool
    {
        return $this !== self::Workspace;
    }
}
