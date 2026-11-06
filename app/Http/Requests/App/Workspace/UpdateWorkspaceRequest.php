<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Workspace;

use App\Support\UrlNormalizer;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkspaceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'brand_website' => UrlNormalizer::withDefaultScheme($this->input('brand_website')),
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
