<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ChangePlanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $account = $this->user()?->account;

        return $account !== null && $this->user()->can('swapPlan', $account);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $account = $this->user()?->account;
        $subscription = $account?->subscription(Account::SUBSCRIPTION_NAME);
        $interval = $account?->plan?->intervalFor($subscription?->stripe_price) ?? Interval::default();

        return [
            'plan' => [
                'required',
                'string',
                Rule::in(array_map(
                    fn (Slug $slug): string => $slug->value,
                    array_filter(Slug::cases(), fn (Slug $slug): bool => $slug->isLaunchTier()),
                )),
                Rule::exists('plans', 'slug')->where(fn ($query) => $query
                    ->where('is_archived', false)
                    ->whereNotNull($interval === Interval::Yearly ? 'stripe_yearly_price_id' : 'stripe_monthly_price_id')),
            ],
        ];
    }
}
