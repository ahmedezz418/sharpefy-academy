<?php

namespace App\Http\Requests;

use App\Support\WaveAudio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('student');
    }

    public function rules(): array
    {
        return ['body' => 'nullable|string|max:10000|required_without:upload', 'audio' => 'required|boolean',
            'upload' => ['nullable', File::types($this->boolean('audio') ? ['wav'] : ['pdf', 'jpg', 'jpeg', 'png', 'txt'])->max(config('learning.file_max_kb')),
                $this->boolean('audio') ? 'extensions:wav' : 'extensions:pdf,jpg,jpeg,png,txt',
                function ($attribute, $file, $fail) {
                    if ($this->boolean('audio')) {
                        if (! WaveAudio::valid($file->getPathname(), config('learning.audio_max_seconds'))) {
                            $fail(__('learning.audio_invalid'));
                        }
                    } else {
                        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
                        if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'text/plain'], true)) {
                            $fail(__('learning.invalid_file'));
                        }
                    }
                }]];
    }
}
