<?php

declare(strict_types=1);

use App\Actions\User\CreateUser;

test('the default trial length is 7 days', function () {
    expect(config('cashier.trial_days'))->toBe(7);
});

test('allow_promotion_codes defaults to false for saas recipe A', function () {
    expect(config('cashier.allow_promotion_codes'))->toBeFalse();
});

test('signup grants a trial of cashier.trial_days in no-card mode', function () {
    config(['trypost.billing.require_card_for_trial' => false]);

    $user = CreateUser::execute([
        'name' => 'Trial User',
        'email' => 'trial@example.com',
        'password' => 'secret123',
    ]);

    expect($user->account->trial_ends_at->toDateString())
        ->toBe(now()->addDays(config('cashier.trial_days'))->toDateString());
});

test('signup casts an environment trial length to an integer', function () {
    config([
        'trypost.billing.require_card_for_trial' => false,
        'cashier.trial_days' => '7',
    ]);

    $today = now();

    $user = CreateUser::execute([
        'name' => 'String Trial User',
        'email' => 'string-trial@example.com',
        'password' => 'secret123',
    ]);

    expect($user->account->trial_ends_at->toDateString())
        ->toBe($today->addDays(7)->toDateString());
});
