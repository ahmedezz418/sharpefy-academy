<?php

namespace App\Http\Requests;

use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourseBuilderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $program = $this->route('program');

        if ($program && $this->routeIs('builder.transition') && $this->input('action') === 'submit') return $this->user()->can('submit', $program);

        return $program ? $this->user()->can($this->routeIs('builder.transition', 'builder.schedule', 'builder.pricing', 'builder.duplicate') ? 'publish' : 'update', $program) : $this->user()->can('create', Program::class);
    }

    public function rules(): array
    {
        $revision = ['revision' => ['required', 'integer', 'min:0'], 'state' => ['prohibited'], 'status' => ['prohibited'], 'staff_notes' => ['prohibited']];
        $localized = fn ($max) => ['array:ar,en,fr', function ($attribute, $values, $fail) use ($max) {
            if (! is_array($values)) {
                $fail(__('redesign.invalid'));

                return;
            }
            foreach ($values as $value) {
                if ($value !== null && (! is_string($value) || mb_strlen($value) > $max)) {
                    $fail(__('redesign.invalid'));
                }
            }
        }];

        return match ($this->route()->getName()) {
            'builder.store' => ['department_id' => ['required', 'integer', 'exists:departments,id'], 'template' => ['nullable', Rule::in(['blank', 'guided'])]],
            'builder.autosave' => $revision + [
                'titles' => $localized(255), 'summaries' => $localized(3000), 'descriptions' => $localized(20000),
                'department_id' => ['sometimes', 'required', 'integer', 'exists:departments,id'],
                'level' => ['nullable', 'string', 'max:32'], 'age_range' => ['nullable', 'string', 'max:16'],
                'sessions_count' => ['sometimes', 'integer', 'min:0', 'max:500'], 'minutes_per_session' => ['sometimes', 'integer', 'min:0', 'max:480'],
                'weeks' => ['sometimes', 'integer', 'min:0', 'max:104'],
            ],
            'builder.structure' => $revision + [
                'units' => ['required', 'array', 'max:100'], 'units.*' => ['array:id,titles,lesson_ids'],
                'units.*.id' => ['nullable', 'integer', 'distinct'], 'units.*.titles' => ['required', ...$localized(255)],
                'units.*.lesson_ids' => ['present', 'array', 'max:500'], 'units.*.lesson_ids.*' => ['integer', 'distinct'],
            ],
            'builder.cover' => $revision + ['upload' => ['required', 'file', 'mimes:jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096']],
            'builder.transition' => $revision + ['action' => ['required', Rule::in(['submit', 'approve', 'revise', 'publish', 'unpublish'])]],
            'builder.schedule' => $revision + [
                'name' => ['required', 'string', 'max:120'], 'teacher_id' => ['required', 'integer', 'exists:users,id'],
                'plan_id' => ['nullable', 'integer'], 'capacity' => ['required', 'integer', 'between:1,30'],
                'timezone' => ['required', 'timezone:all'], 'weekdays' => ['required', 'array', 'min:1', 'max:7'],
                'weekdays.*' => ['integer', 'between:1,7', 'distinct'], 'start_time' => ['required', 'date_format:H:i'],
                'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            ],
            'builder.pricing' => $revision + [
                'names' => ['required', ...$localized(120)], 'price_cents' => ['nullable', 'integer', 'min:0', 'max:500000'],
                'sessions_per_month' => ['required', 'integer', 'between:1,31'], 'group_size' => ['required', 'integer', 'between:1,30'],
            ],
            'builder.duplicate' => ['department_id' => ['nullable', 'integer', 'exists:departments,id']],
            default => [],
        };
    }
}
