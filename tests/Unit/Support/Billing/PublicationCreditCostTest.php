<?php

declare(strict_types=1);

use App\Enums\SocialAccount\Platform;
use App\Models\Post;
use App\Support\Billing\PublicationCreditCost;

/**
 * The tariff is a per-post rule — every post is one destination — so these
 * tests pin the shape of the seam rather than just X's numbers: adding a
 * chargeable network must be a single arm in the cost table, and the billable
 * list must follow it.
 */
function postFor(Platform $platform, string $content): Post
{
    $post = new Post;
    $post->platform = $platform;
    $post->content = $content;

    return $post;
}

test('the billable network list is derived from the tariff table', function () {
    $cost = app(PublicationCreditCost::class);
    $billable = $cost->billablePlatforms();

    foreach (Platform::cases() as $platform) {
        $expected = in_array($platform->value, $billable, true)
            ? PublicationCreditCost::PLAIN_POST
            : 0;

        expect($cost->forPost(postFor($platform, 'Launch day')))
            ->toBe($expected);
    }
});

test('X is the only network charging credits today', function () {
    expect(app(PublicationCreditCost::class)->billablePlatforms())->toBe(['x']);
});

test('a link raises the cost of an X delivery', function () {
    $cost = app(PublicationCreditCost::class);

    expect($cost->forPost(postFor(Platform::X, 'Just a thought')))
        ->toBe(PublicationCreditCost::PLAIN_POST)
        ->and($cost->forPost(postFor(Platform::X, 'Read https://example.com/news')))
        ->toBe(PublicationCreditCost::LINKED_POST)
        ->and(PublicationCreditCost::PLAIN_POST)
        ->toBeLessThan(PublicationCreditCost::LINKED_POST);
});

test('a defused X link costs as a plain post', function () {
    config()->set('trypost.platforms.x.defuse_links', true);

    $cost = app(PublicationCreditCost::class);

    // With defusing on, the published text is `example(.)com/news` — no link —
    // so X bills the plain rate and the delivery must cost one credit.
    expect($cost->forPost(postFor(Platform::X, 'Read https://example.com/news')))
        ->toBe(PublicationCreditCost::PLAIN_POST);
});

test('a network that is not billable costs nothing even with a link', function () {
    $cost = app(PublicationCreditCost::class);

    expect($cost->forPost(postFor(Platform::LinkedIn, 'Read https://example.com/news')))
        ->toBe(0);
});

test('a draft without a channel costs nothing', function () {
    expect(app(PublicationCreditCost::class)->forPost(new Post))
        ->toBe(0);
});
