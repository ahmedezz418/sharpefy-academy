<?php

namespace App\Http\Requests;

use App\Models\InstructorProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InstructorProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('profile') ? $this->user()->can('moderate', $this->route('profile')) : $this->user()->can('create', InstructorProfile::class);
    }
    public function rules(): array
    {
        if ($this->routeIs('instructor.moderate')) return ['action' => ['required', Rule::in(['approve', 'hide'])]];
        if ($this->routeIs('instructor.photo')) return ['photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096']];
        $id = InstructorProfile::where('user_id', $this->user()->id)->value('id');
        return [
            'slug' => [$id ? 'sometimes' : 'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('instructor_profiles')->ignore($id)],
            'display_name' => [$id ? 'sometimes' : 'required', 'string', 'max:120'],
            'headline' => ['sometimes', 'array:ar,en,fr'], 'headline.*' => ['nullable', 'string', 'max:255'],
            'bio' => ['sometimes', 'array:ar,en,fr'], 'bio.*' => ['nullable', 'string', 'max:10000'],
            'qualifications' => ['sometimes', 'array:ar,en,fr'], 'qualifications.*' => ['nullable', 'string', 'max:3000'],
            'specialties' => ['sometimes', 'array', 'max:20'], 'specialties.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->where('active', true)],
            'languages' => ['sometimes', 'array', 'max:20'], 'languages.*' => ['string', 'distinct', 'regex:/^[a-z]{2,3}$/'],
            'experience_years' => ['nullable', 'integer', 'between:0,80'],
            'country' => ['required_with:city', 'string', 'size:2'], 'city' => ['required_with:country', 'string', 'max:120'],
            'public_consent' => ['sometimes', 'boolean'],
            'lat' => ['prohibited'], 'lng' => ['prohibited'], 'address' => ['prohibited'], 'user_id' => ['prohibited'],
            'visibility' => ['prohibited'], 'approved_at' => ['prohibited'], 'approved_by' => ['prohibited'], 'photo_path' => ['prohibited'], 'derivative_path' => ['prohibited'],
        ];
    }
}
