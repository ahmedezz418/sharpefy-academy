<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ExamRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'cohort_id' => ['required', 'integer', 'exists:cohorts,id'],
            'title' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'duration_minutes' => ['nullable', 'integer', 'between:1,240'],
            'pass_percent' => ['sometimes', 'required', 'integer', 'between:1,100'],
            'draw_count' => ['nullable', 'integer', 'min:1', 'max:100'],
            'shuffle_options' => ['sometimes', 'boolean'],
            'questions' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'questions.*' => ['required', 'array:prompt,options,correct_index,points'],
            'questions.*.prompt' => ['required', 'string', 'max:3000'],
            'questions.*.options' => ['required', 'array', 'list', 'min:2', 'max:8'],
            'questions.*.options.*' => ['required', 'string', 'max:1000'],
            'questions.*.correct_index' => ['required', 'integer', 'min:0'],
            'questions.*.points' => ['required', 'integer', 'between:1,100'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($this->filled('draw_count') && (int) $this->input('draw_count') > count((array) $this->input('questions', []))) {
                $validator->errors()->add('draw_count', __('academics.invalid'));
            }
            foreach ((array) $this->input('questions', []) as $i => $q) {
                if (is_array($q) && (is_int($q['correct_index'] ?? null) || is_string($q['correct_index'] ?? null)) && is_array($q['options'] ?? null) &&
                    ! array_key_exists($q['correct_index'], $q['options'])) {
                    $validator->errors()->add("questions.$i.correct_index", __('exams.correct_required'));
                }
            }
        }];
    }
}
