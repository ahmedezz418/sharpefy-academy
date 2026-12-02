<?php

namespace App\Http\Requests;

use App\Models\AssistantConversation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssistantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ! $this->session()->has('impersonator_id') && $this->user()->can('create', AssistantConversation::class);
    }

    public function rules(): array
    {
        if ($this->routeIs('assistant.consent')) {
            return ['accepted' => ['required', 'boolean'], 'version' => ['required', 'string', Rule::in([config('assistant.consent_version')])]];
        }

        return [
            'tool' => ['required', Rule::in(['explain_screen', 'find_setting', 'draft_description', 'translate_draft'])],
            'text' => ['nullable', 'string', 'max:2000'], 'screen' => ['nullable', 'string', 'max:80'],
            'source_locale' => ['required_if:tool,translate_draft', Rule::in(['ar', 'en', 'fr'])],
            'target_locale' => ['required_if:tool,translate_draft', 'different:source_locale', Rule::in(['ar', 'en', 'fr'])],
            'conversation_id' => ['nullable', 'integer'],
            // No caller-supplied context, business IDs, provider messages or executable tools.
            'context' => ['prohibited'], 'student_id' => ['prohibited'], 'program_id' => ['prohibited'], 'messages' => ['prohibited'],
        ];
    }
}
