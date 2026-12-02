<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('create', Category::class); }

    public function rules(): array
    {
        if ($this->routeIs('categories.reorder')) {
            return ['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['required', 'integer', 'distinct', 'exists:categories,id']];
        }
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';
        return [
            'slug' => [$required, 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories')->ignore($this->route('category'))],
            'names' => [$required, 'array:ar,en,fr'], 'names.ar' => ['required_with:names', 'string', 'max:255'],
            'names.en' => ['required_with:names', 'string', 'max:255'], 'names.fr' => ['required_with:names', 'string', 'max:255'],
            'descriptions' => ['nullable', 'array:ar,en,fr'], 'descriptions.*' => ['nullable', 'string', 'max:3000'],
            'parent_id' => ['nullable', 'integer', 'exists:categories,id'],
            'icon_key' => ['nullable', 'string', 'max:80', 'regex:/^[a-z0-9-]+:[a-z0-9-]+$/'],
            'colour' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'active' => ['sometimes', 'boolean'], 'show_on_home' => ['sometimes', 'boolean'], 'featured' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ];
    }
}
