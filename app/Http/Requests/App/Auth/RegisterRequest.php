<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Auth;

use App\Enums\Billing\Interval;
use App\Enums\Plan\Slug;
use App\Enums\User\Locale;
use App\Enums\User\TimeFormat;
use App\Enums\User\WeekStart;
use App\Models\Invite;
use App\Models\User;
use App\Support\Security\BotGuard;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The signup form has no language field: a visitor signs up in the language
     * the site is being served in, and that is what `SetLocale` already put on
     * the request (URL prefix, stored preference or `locale` cookie, defaulting
     * to pt-BR). Deriving it here keeps the stored `users.locale` valid without
     * asking the visitor to pick it twice.
     *
     * A client that does send one keeps control of it, including the rejection
     * of an unsupported value (the enum rule below).
     */
    protected function prepareForValidation(): void
    {
        if ($this->filled('locale')) {
            return;
        }

        $this->merge([
            'locale' => (Locale::tryFrom(app()->getLocale()) ?? Locale::DEFAULT)->value,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = array_merge(BotGuard::rules(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'plan' => [
                'nullable',
                Rule::in(array_map(
                    fn (Slug $slug): string => $slug->value,
                    array_filter(Slug::cases(), fn (Slug $slug): bool => $slug->isLaunchTier()),
                )),
            ],
            'interval' => ['nullable', Rule::enum(Interval::class)],
            'locale' => ['required', Rule::enum(Locale::class)],
            'timezone' => ['nullable', 'string'],
            'week_starts_on' => ['nullable', Rule::enum(WeekStart::class)],
            'time_format' => ['nullable', Rule::enum(TimeFormat::class)],
        ]);

        // An invited member joins an existing account; only a brand new signup
        // has to actively accept the terms. Validating a real invite (not just
        // a present id) keeps a bogus id from skipping the gate.
        if ($this->invite() === null) {
            $rules['terms'] = ['accepted'];
        }

        return $rules;
    }

    public function planSlug(): Slug
    {
        $slug = Slug::tryFrom($this->string('plan')->toString());

        return $slug?->isLaunchTier() === true ? $slug : Slug::default();
    }

    public function invite(): ?Invite
    {
        return Invite::fromId($this->string('invite')->toString());
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $invite = $this->invite();

            if ($invite && ! $invite->isFor($this->string('email')->toString())) {
                $validator->errors()->add(
                    'email',
                    __('settings.members.flash.wrong_email'),
                );
            }
        });
    }
}
