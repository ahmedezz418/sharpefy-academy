<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseExtrasRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('update', $this->route('program')); }
    public function rules(): array
    {
        $rules = ['revision' => ['required', 'integer', 'min:0'], 'category_id' => ['sometimes', 'required', 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'slug' => ['sometimes', 'required', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('programs')->ignore($this->route('program'))],
            'tags' => ['sometimes', 'array', 'max:30'], 'tags.*' => ['string', 'max:60', 'distinct'],
            'prerequisites' => ['sometimes', 'array', 'max:30'], 'prerequisites.*' => ['string', 'distinct', 'exists:programs,code'],
            'access_days' => ['nullable', 'integer', 'between:1,3650'],
            'state' => ['prohibited'], 'status' => ['prohibited'], 'staff_notes' => ['prohibited'],
            'extras' => ['sometimes', 'array:outcomes,requirements,audience,faqs,intro_video_url,meta_titles,meta_descriptions,co_teacher_ids,related_program_ids,certificate_rule,language'],
            'extras.language' => ['nullable', 'string', 'regex:/^[a-z]{2,3}$/'],
            'extras.intro_video_url' => (new LessonRequest)->rules()['video_url'],
            'extras.co_teacher_ids' => ['sometimes', 'array', 'max:20'], 'extras.co_teacher_ids.*' => ['integer', 'distinct', 'exists:users,id'],
            'extras.related_program_ids' => ['sometimes', 'array', 'max:20'], 'extras.related_program_ids.*' => ['integer', 'distinct', 'exists:programs,id'],
            'extras.certificate_rule' => ['nullable', 'array:completion_percent,assignments_accepted'],
            'extras.certificate_rule.completion_percent' => ['required_with:extras.certificate_rule', 'integer', 'between:1,100'],
            'extras.certificate_rule.assignments_accepted' => ['required_with:extras.certificate_rule', 'boolean'],
        ];
        foreach (['outcomes', 'requirements', 'audience'] as $field) {
            $rules['extras.'.$field] = ['sometimes', 'array:ar,en,fr'];
            $rules['extras.'.$field.'.*'] = ['array', 'max:50'];
            $rules['extras.'.$field.'.*.*'] = ['required', 'string', 'max:1000'];
        }
        foreach (['meta_titles' => 255, 'meta_descriptions' => 500] as $field => $max) {
            $rules['extras.'.$field] = ['sometimes', 'array:ar,en,fr']; $rules['extras.'.$field.'.*'] = ['nullable', 'string', 'max:'.$max];
        }
        $rules['extras.faqs'] = ['sometimes', 'array:ar,en,fr']; $rules['extras.faqs.*'] = ['array', 'max:50'];
        $rules['extras.faqs.*.*'] = ['array:question,answer'];
        foreach (['question' => 500, 'answer' => 3000] as $key => $max) $rules['extras.faqs.*.*.'.$key] = ['required', 'string', 'max:'.$max];
        return $rules;
    }
}
