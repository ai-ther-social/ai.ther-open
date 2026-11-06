<?php

declare(strict_types=1);

namespace App\Http\Requests\App\Workspace;

use App\Enums\Workspace\ContentLanguage;
use App\Models\Workspace;
use App\Support\UrlNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkspaceRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'brand_website' => UrlNormalizer::withDefaultScheme($this->input('brand_website')),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()->can('create', Workspace::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'brand_website' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'brand_description' => ['nullable', 'string', 'max:2000'],
            'brand_voice_traits' => ['nullable', 'array'],
            'brand_voice_traits.*' => ['string'],
            'brand_color' => ['nullable', 'string', 'max:32'],
            'background_color' => ['nullable', 'string', 'max:32'],
            'text_color' => ['nullable', 'string', 'max:32'],
            'content_language' => ['nullable', 'string', Rule::in(ContentLanguage::values())],
        ];
    }
}
