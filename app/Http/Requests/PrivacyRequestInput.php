<?php

namespace App\Http\Requests;

use App\Models\PrivacyRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrivacyRequestInput extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', PrivacyRequest::class) && ! $this->session()->has('impersonator_id');
    }

    public function rules(): array
    {
        return ['subject_id' => ['required', 'integer'], 'kind' => ['required', Rule::in(['export', 'deletion'])]];
    }
}
