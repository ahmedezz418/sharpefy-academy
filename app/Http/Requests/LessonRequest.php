<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class LessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kind = $this->input('kind');
        $types = match ($kind) {
            'video' => ['mp4'], 'audio' => ['mp3', 'wav', 'ogg', 'm4a'], default => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'txt']
        };

        return [
            'titles.ar' => [($this->route('program')?->programme_type || $this->is('admin/academy-launch/content')) ? 'nullable' : 'required', 'string', 'max:255'],
            'titles.en' => ['nullable', 'string', 'max:255'],
            'titles.fr' => ['nullable', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:255'],
            'kind' => ['required', Rule::in(['text', 'file', 'video', 'audio'])],
            'body' => ['nullable', 'string', 'max:100000'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'video_url' => ['nullable', 'url:https', 'max:2048', function ($attribute, $value, $fail) {
                $host = strtolower(parse_url($value, PHP_URL_HOST) ?? '');
                if (! in_array($host, ['www.youtube.com', 'youtube.com', 'youtu.be', 'player.vimeo.com', 'vimeo.com', 'iframe.mediadelivery.net'], true)
                    || parse_url($value, PHP_URL_USER) || parse_url($value, PHP_URL_PORT)) {
                    $fail(__('learning.invalid_video'));
                }
            }],
            'upload' => ['nullable', File::types($types)->max(config($kind === 'video' ? 'learning.video_max_kb' : 'learning.file_max_kb')),
                'extensions:'.implode(',', $types), function ($attribute, $file, $fail) use ($kind) {
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getPathname());
                    $allowed = match ($kind) {
                        'video' => ['video/mp4'],
                        'audio' => ['audio/mpeg', 'audio/x-wav', 'audio/wav', 'audio/ogg', 'audio/x-m4a', 'audio/mp4'],
                        default => ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'text/plain'],
                    };
                    if (! in_array($mime, $allowed, true)) {
                        $fail(__('learning.invalid_file'));
                    }
                }],
        ];
    }
}
