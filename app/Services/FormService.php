<?php

namespace App\Services;

use App\Models\ConsentRecord;
use App\Models\FormDefinition;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FormService
{
    public const TYPES = ['text', 'long_text', 'number', 'email', 'phone', 'select', 'radio', 'checkbox', 'date', 'file', 'consent'];

    public function save(?FormDefinition $form, array $data): FormDefinition
    {
        $translated = ($data['status'] ?? 'draft') === 'published' ? 'required' : 'nullable';
        $d = Validator::make($data, [
            'slug' => ['required', 'regex:/^[a-z][a-z0-9-]{2,79}$/', Rule::unique('form_definitions', 'slug')->ignore($form?->id)],
            'titles' => ['required', 'array:ar,en,fr'], 'titles.*' => [$translated, 'string', 'max:200'],
            'titles.ar' => ['required', 'string', 'max:200'], 'titles.en' => [$translated, 'string', 'max:200'], 'titles.fr' => [$translated, 'string', 'max:200'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'fields' => ['required', 'array', 'min:1', 'max:40'], 'fields.*' => ['array:key,type,labels,help,required,options,condition'],
            'fields.*.key' => ['required', 'regex:/^[a-z][a-z0-9_]{0,39}$/', 'distinct'],
            'fields.*.type' => ['required', Rule::in(self::TYPES)], 'fields.*.required' => ['sometimes', 'boolean'],
            'fields.*.labels' => ['required', 'array:ar,en,fr'], 'fields.*.labels.*' => [$translated, 'string', 'max:300'],
            'fields.*.labels.ar' => ['required', 'string', 'max:300'], 'fields.*.labels.en' => [$translated, 'string', 'max:300'], 'fields.*.labels.fr' => [$translated, 'string', 'max:300'],
            'fields.*.help' => ['nullable', 'array:ar,en,fr'], 'fields.*.help.*' => ['nullable', 'string', 'max:500'],
            'fields.*.options' => ['nullable', 'array', 'max:30'], 'fields.*.options.*' => ['array:value,labels'],
            'fields.*.options.*.value' => ['required', 'string', 'max:80'],
            'fields.*.options.*.labels' => ['required', 'array:ar,en,fr'],
            'fields.*.options.*.labels.*' => [$translated, 'string', 'max:200'],
            'fields.*.options.*.labels.ar' => ['required', 'string', 'max:200'], 'fields.*.options.*.labels.en' => [$translated, 'string', 'max:200'], 'fields.*.options.*.labels.fr' => [$translated, 'string', 'max:200'],
            'fields.*.condition' => ['nullable', 'array:field,equals'], 'fields.*.condition.field' => ['required_with:fields.*.condition', 'string'],
            'fields.*.condition.equals' => ['required_with:fields.*.condition'],
        ])->validate();
        $seen = [];
        foreach ($d['fields'] as $f) {
            if (isset($f['condition'])) {
                $prior = $seen[$f['condition']['field']] ?? null;
                if (! $prior || in_array($prior['type'], ['file', 'long_text']) || ! is_scalar($f['condition']['equals'])) {
                    $this->invalid('fields');
                }
            }
            if (in_array($f['type'], ['select', 'radio'])) {
                $opts = array_column($f['options'] ?? [], 'value');
                if (! $opts || count(array_unique($opts)) !== count($opts)) {
                    $this->invalid('fields');
                }
            }
            $seen[$f['key']] = $f;
        }

        return DB::transaction(function () use ($form, $d) {
            $form = $form ? FormDefinition::whereKey($form->id)->lockForUpdate()->firstOrFail() : new FormDefinition;
            $form->fill(array_intersect_key($d, array_flip(['slug', 'titles', 'fields'])));
            $form->forceFill(['status' => $d['status'], 'revision' => $form->exists ? $form->revision + 1 : 1])->save();

            return $form;
        });
    }

    private function comparable(mixed $value): string
    {
        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    public function visible(array $f, array $answers): bool
    {
        $c = $f['condition'] ?? null;
        if (! $c) {
            return true;
        }

        return array_key_exists($c['field'], $answers) && $this->comparable($answers[$c['field']]) === $this->comparable($c['equals']);
    }

    public function submit(FormDefinition $form, Request $r): FormSubmission
    {
        $input = $r->validate(['revision' => ['required', 'integer', Rule::in([$form->revision])], 'answers' => ['required', 'array'], 'website' => ['nullable', 'string', 'max:0']]);
        $answers = [];
        $paths = [];
        $errors = [];
        try {
            foreach ($form->fields as $f) {
                if (! $this->visible($f, $answers)) {
                    continue;
                }
                $key = $f['key'];
                $type = $f['type'];
                $rules = [($f['required'] ?? false) ? 'required' : 'nullable'];
                $rules = array_merge($rules, match ($type) {
                    'number' => ['numeric', 'between:-100000000,100000000'],
                    'email' => ['email', 'max:254'],'phone' => ['string', 'regex:/^[+0-9 ()-]{5,32}$/'],
                    'date' => ['date_format:Y-m-d'],'select','radio' => [Rule::in(array_column($f['options'], 'value'))],
                    'checkbox' => ['boolean'],'consent' => ($f['required'] ?? false) ? ['accepted'] : ['boolean'],
                    'file' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
                    default => ['string', 'max:'.($type === 'long_text' ? 5000 : 500)],
                });
                $value = $r->file('answers.'.$key) ?? ($input['answers'][$key] ?? (in_array($type, ['checkbox', 'consent']) ? false : null));
                $validator = Validator::make(['answers' => [$key => $value]], ['answers.'.$key => $rules]);
                if ($validator->fails()) {
                    $errors = array_merge($errors, $validator->errors()->messages());

                    continue;
                }
                if ($type === 'file' && $value) {
                    $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($value->getRealPath());
                    if (! in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true)) {
                        $this->invalid('answers.'.$key);
                    }
                    $path = $value->store('submissions', 'forms');
                    $paths[] = $path;
                    $answers[$key] = ['path' => $path, 'name' => basename($value->getClientOriginalName()), 'mime' => $mime];
                } elseif ($value !== null) {
                    $answers[$key] = $value;
                }
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            return DB::transaction(function () use ($form, $r, $answers) {
                $locked = FormDefinition::whereKey($form->id)->lockForUpdate()->firstOrFail();
                if ($locked->revision !== $form->revision || $locked->status !== 'published') {
                    $this->invalid('revision');
                }
                $submission = FormSubmission::create(['form_definition_id' => $form->id, 'user_id' => $r->user()?->id, 'answers' => $answers, 'schema_snapshot' => $form->fields, 'revision' => $form->revision]);
                foreach ($form->fields as $f) {
                    if ($f['type'] === 'consent' && array_key_exists($f['key'], $answers)) {
                        ConsentRecord::create(['user_id' => $r->user()?->id, 'form_submission_id' => $submission->id, 'purpose' => 'form:'.$form->id.':'.$f['key'], 'policy_version' => 'form-'.$form->id.'-r'.$form->revision, 'accepted' => (bool) $answers[$f['key']]]);
                    }
                }
                foreach (User::role(['admin', 'super_admin'])->where('status', 'approved')->get() as $admin) {
                    app(CommunicationService::class)->send($admin, 'form_received', '/admin/forms/'.$form->id.'/submissions', 'form:'.$submission->id);
                }
                if ($r->user() && $form->kind === 'placement') {
                    app(CommunicationService::class)->send($r->user(), 'placement_received', '/requests/'.$submission->id, 'placement:'.$submission->id);
                }

                return $submission;
            });
        } catch (\Throwable $e) {
            foreach ($paths as $p) {
                Storage::disk('forms')->delete($p);
            }throw $e;
        }
    }

    public function review(FormSubmission $submission, array $data, User $by): void
    {
        DB::transaction(function () use ($submission, $data, $by) {
            $submission = FormSubmission::whereKey($submission->id)->lockForUpdate()->firstOrFail();
            if ($submission->status === 'approved' && $data['status'] !== 'approved') {
                $this->invalid('status');
            }
            $submission->forceFill($data)->save();
            if ($submission->user_id && ($data['recommended_program_id'] ?? $data['assessment_at'] ?? null)) {
                app(CommunicationService::class)->send($submission->user, 'placement_result', '/requests/'.$submission->id, 'result:'.$submission->id.':'.$submission->updated_at->format('Uu'));
            }
            activity('forms')->causedBy($by)->performedOn($submission)->event('form.reviewed')->log('form.reviewed');
        });
    }

    private function invalid(string $field): never
    {
        throw ValidationException::withMessages([$field => __('forms.invalid')]);
    }
}
