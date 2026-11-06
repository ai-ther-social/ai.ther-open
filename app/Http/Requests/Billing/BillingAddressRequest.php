<?php

declare(strict_types=1);

namespace App\Http\Requests\Billing;

use App\Rules\ValidBrazilianTaxId;
use Illuminate\Foundation\Http\FormRequest;

class BillingAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAccountOwner() === true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->string('lookup')->toString() === '1') {
            return ['zipcode' => ['required', 'string', 'regex:/^\d{8}$/']];
        }

        return [
            'tax_id' => ['required', 'string', new ValidBrazilianTaxId],
            'zipcode' => ['required', 'string', 'regex:/^\d{8}$/'],
            'street' => ['required', 'string', 'max:255'],
            'number' => ['required', 'string', 'max:20'],
            'complement' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', 'string', 'size:2'],
        ];
    }
}
