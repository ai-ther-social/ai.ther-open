<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Models\Plan;

test('plan can be created with factory', function () {
    Plan::where('slug', Slug::Anjo)->delete();
    $plan = Plan::factory()->create();

    expect($plan)->toBeInstanceOf(Plan::class)
        ->and($plan->slug)->toBe(Slug::Anjo)
        ->and($plan->name)->toBe('Anjo')
        ->and($plan->annual_price_cents)->toBe(39000)
        ->and($plan->annual_discount_percent)->toBe('16.67')
        ->and($plan->is_archived)->toBeFalse();
});

test('plan slug is cast to enum', function () {
    $plan = Plan::where('slug', Slug::Querubim)->firstOrFail();

    expect($plan->slug)->toBeInstanceOf(Slug::class)
        ->and($plan->slug)->toBe(Slug::Querubim)
        ->and($plan->slug->label())->toBe('Querubim');
});

test('active scope excludes archived plans', function () {
    $activeBefore = Plan::active()->count();

    $plan = Plan::where('slug', Slug::Anjo)->firstOrFail();
    $plan->update(['is_archived' => true]);

    expect(Plan::active()->count())->toBe($activeBefore - 1);
});

test('commercial limit fields are cast correctly', function () {
    $plan = Plan::where('slug', Slug::Anjo)->firstOrFail();

    expect($plan->monthly_price_cents)->toBeInt()
        ->and($plan->workspace_limit)->toBeInt()
        ->and($plan->editor_limit)->toBeInt()
        ->and($plan->monthly_content_limit)->toBeInt()
        ->and($plan->monthly_credits_limit)->toBeInt()
        ->and($plan->monthly_publication_credits_limit)->toBeInt()
        ->and($plan->sort)->toBeInt();
});

test('annual billing fields are cast correctly', function () {
    $plan = Plan::where('slug', Slug::Anjo)->firstOrFail();

    expect($plan->annual_price_cents)->toBeInt()
        ->and($plan->annual_discount_percent)->toBeString()
        ->and($plan->annual_discount_percent)->toBe('16.67');
});
