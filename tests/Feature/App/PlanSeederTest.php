<?php

declare(strict_types=1);

use App\Enums\Plan\Slug;
use App\Models\Plan;
use Database\Seeders\PlanSeeder;

test('seeder creates the three launch plans and archives the upstream ones', function () {
    expect(Plan::count())->toBe(6);

    $anjo = Plan::where('slug', Slug::Anjo)->first();
    $querubim = Plan::where('slug', Slug::Querubim)->first();
    $serafim = Plan::where('slug', Slug::Serafim)->first();

    expect($anjo->monthly_price_cents)->toBe(3900)
        ->and($anjo->annual_price_cents)->toBe(39000)
        ->and($anjo->workspace_limit)->toBe(1)
        ->and($querubim->monthly_price_cents)->toBe(8900)
        ->and($querubim->annual_price_cents)->toBe(89000)
        ->and($querubim->workspace_limit)->toBe(3)
        ->and($querubim->is_recommended)->toBeTrue()
        ->and($serafim->monthly_price_cents)->toBe(17900)
        ->and($serafim->annual_price_cents)->toBe(179000)
        ->and($serafim->workspace_limit)->toBe(10);

    expect(Plan::whereIn('slug', [Slug::Socials, Slug::Workspaces, Slug::Workspace])->where('is_archived', false)->count())->toBe(0);
});

test('seeder is idempotent and keeps an edited annual discount', function () {
    Plan::where('slug', Slug::Anjo)->update(['annual_discount_percent' => 25]);

    $this->seed(PlanSeeder::class);

    expect(Plan::count())->toBe(6)
        ->and(Plan::where('slug', Slug::Anjo)->value('annual_price_cents'))->toBe(3900 * 9);
});

test('only the launch plans are active, ordered by sort', function () {
    $active = Plan::active()->orderBy('sort')->get();

    expect($active->pluck('slug')->all())->toBe([Slug::Anjo, Slug::Querubim, Slug::Serafim]);
});
