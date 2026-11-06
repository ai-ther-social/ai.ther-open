<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Billing;

use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ChangePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAccountOwner();
    }

    /**
     * The billing page posts `plan_id` + `interval`; the older in-page picker
     * posted the plan `slug` alone, so both contracts stay accepted.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'plan_id' => [
                'nullable',
                'uuid',
                Rule::exists('plans', 'id')->where(fn ($query) => $query->where('is_archived', false)),
            ],
            'plan' => [
                'nullable',
                'string',
                Rule::in(array_map(
                    fn (Slug $slug): string => $slug->value,
                    array_filter(Slug::cases(), fn (Slug $slug): bool => $slug->isLaunchTier()),
                )),
            ],
            'interval' => ['nullable', Rule::enum(Interval::class)],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (blank($this->input('plan_id')) && blank($this->input('plan'))) {
                    $validator->errors()->add('plan', __('billing.plan_change.unavailable'));
                }
            },
        ];
    }
}
