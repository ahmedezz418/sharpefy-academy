<?php

namespace App\Http\Requests;

class BuilderLessonRequest extends LessonRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('program'));
    }

    public function rules(): array
    {
        return array_replace(parent::rules(), ['kind' => ['required', \Illuminate\Validation\Rule::in(['text', 'file', 'video', 'audio', 'session', 'assignment', 'quiz'])]]) + ['duration_minutes' => ['nullable', 'integer', 'between:0,1440'], 'free_preview' => ['sometimes', 'boolean'], 'exam_id' => ['nullable','integer'], 'class_session_id' => ['nullable', 'integer'], 'assignment_id' => ['nullable', 'integer'], 'revision' => ['required', 'integer', 'min:0'], 'course_unit_id' => ['required', 'integer'], 'state' => ['prohibited'], 'staff_notes' => ['prohibited']];
    }
}
