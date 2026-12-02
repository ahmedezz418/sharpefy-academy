<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublicCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(['registration_open', 'full', 'started'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'level' => ['nullable', 'string', 'max:32'], 'age_range' => ['nullable', 'string', 'max:16'],
            'language' => ['nullable', Rule::in(['ar','en','fr'])], 'price' => ['nullable', Rule::in(['free','paid'])],
            'availability' => ['nullable', Rule::in(['coming_soon', 'registration_open', 'full', 'started'])],
            'sort' => ['nullable', Rule::in(['newest', 'title', 'code'])],
        ];
    }
}
