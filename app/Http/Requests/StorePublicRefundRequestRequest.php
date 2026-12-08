<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\RefundRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePublicRefundRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'contact_email' => ['required', 'email', 'max:255'],
            'approximate_date' => ['nullable', 'date'],
            'approximate_amount' => ['nullable', 'string', 'max:64'],
            'payment_method' => ['nullable', 'string', Rule::in(RefundRequest::PAYMENT_METHODS)],
            'reason' => ['required', 'string', Rule::in(RefundRequest::REASONS)],
            'details' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
