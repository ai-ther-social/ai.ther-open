<?php

declare(strict_types=1);

namespace App\Support\Billing;

use App\Enums\SocialAccount\Platform;
use App\Models\Post;
use App\Services\Social\ContentSanitizer;

/**
 * The tariff table for publishing.
 *
 * Networks bill differently, so credit cost is modelled as a per-post rule —
 * every post is one destination — rather than a property of one network: X
 * charges per delivery and much more when the post carries a link, every other
 * network is free to publish through. Adding a chargeable network is one arm in
 * `cost()` — `billablePlatforms()` reads the same table, so the editor gate and
 * the usage copy follow along without naming a network anywhere else.
 */
final readonly class PublicationCreditCost
{
    public const PLAIN_POST = 1;

    public const LINKED_POST = 15;

    public function __construct(private ContentSanitizer $contentSanitizer) {}

    public function forPost(Post $post): int
    {
        $platform = $post->platform;

        if ($platform === null) {
            return 0;
        }

        // Cost follows what is actually sent, not the raw draft. X defuses
        // links before publishing when X_DEFUSE_LINKS is on, and a defused post
        // is billed by X at the plain-post rate — so it must cost one credit.
        $content = $this->contentSanitizer->sanitize(
            (string) $post->content,
            $platform,
        );

        return $this->cost(
            $platform,
            $this->contentSanitizer->containsLink($content),
        );
    }

    /**
     * Platform values whose delivery can cost credits, derived from the tariff
     * table so the two can never drift apart.
     *
     * @return array<int, string>
     */
    public function billablePlatforms(): array
    {
        return array_values(array_map(
            fn (Platform $platform): string => $platform->value,
            array_filter(
                Platform::cases(),
                fn (Platform $platform): bool => $this->cost($platform, true) > 0
                    || $this->cost($platform, false) > 0,
            ),
        ));
    }

    /**
     * Credits a single delivery to the given network costs. Zero means free.
     */
    private function cost(Platform $platform, bool $hasLink): int
    {
        return match ($platform) {
            Platform::X => $hasLink ? self::LINKED_POST : self::PLAIN_POST,
            default => 0,
        };
    }
}
