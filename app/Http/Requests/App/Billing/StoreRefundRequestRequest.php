<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Billing;

use App\Models\RefundRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRefundRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAccountOwner() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'invoice_id' => ['required', 'uuid'],
            'reason' => ['required', 'string', Rule::in(RefundRequest::REASONS)],
            'payment_method' => ['nullable', 'string', Rule::in(RefundRequest::PAYMENT_METHODS)],
            'details' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
