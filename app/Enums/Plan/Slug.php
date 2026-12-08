<?php

declare(strict_types=1);

namespace App\Enums\Plan;

enum Slug: string
{
    case Anjo = 'anjo';
    case Querubim = 'querubim';
    case Serafim = 'serafim';

    /**
     * Upstream plans, kept archived so existing accounts and subscriptions
     * still resolve to a row.
     */
    case Workspace = 'workspace';
    case Socials = 'socials';
    case Workspaces = 'workspaces';

    public function label(): string
    {
        return match ($this) {
            self::Anjo => 'Anjo',
            self::Querubim => 'Querubim',
            self::Serafim => 'Serafim',
            self::Workspace => 'Workspace',
            self::Socials => 'Socials',
            self::Workspaces => 'Workspaces',
        };
    }

    public function isLaunchTier(): bool
    {
        return in_array($this, [self::Anjo, self::Querubim, self::Serafim], true);
    }

    public function includesDeveloperIntegrations(): bool
    {
        return in_array($this, [self::Querubim, self::Serafim, self::Workspaces], true);
    }
}
