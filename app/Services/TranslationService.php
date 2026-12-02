<?php

namespace App\Services;

use App\Jobs\DraftTranslation;
use App\Models\FormDefinition;
use App\Models\TranslationDraft;
use App\Models\User;
use App\Translation\TranslationDrafter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TranslationService
{
    private function fail(string $key): never
    {
        throw ValidationException::withMessages([$key => __('forms.invalid')]);
    }

    private function value(FormDefinition $f, string $path, string $locale): ?string
    {
        if ($path === 'titles') {
            return $f->titles[$locale] ?? null;
        }
        if (preg_match('/^fields\.([0-9]+)\.(labels|help)$/', $path, $m)) {
            return $f->fields[(int) $m[1]][$m[2]][$locale] ?? null;
        }
        $this->fail('path');
    }

    public function request(array $data): TranslationDraft
    {
        if (! config('translation.enabled')) {
            $this->fail('translation');
        }
        $f = FormDefinition::findOrFail($data['form_definition_id']);
        $source = $this->value($f, $data['path'], $data['source_locale']);
        if (! $source) {
            $this->fail('source_locale');
        }
        if ($this->value($f, $data['path'], $data['target_locale'])) {
            $this->fail('target_locale');
        }
        $draft = TranslationDraft::create($data + ['revision' => $f->revision, 'source_text' => $source]);
        DraftTranslation::dispatch($draft->id);

        return $draft;
    }

    public function generate(int $id): void
    {
        $d = TranslationDraft::findOrFail($id);
        if ($d->status !== 'pending' || ! config('translation.enabled')) {
            return;
        }
        $text = app(TranslationDrafter::class)->draft($d->source_text, $d->source_locale, $d->target_locale);
        if (trim($text) === '' || mb_strlen($text) > 5000) {
            throw new \RuntimeException('Invalid draft');
        }
        DB::transaction(function () use ($id, $text) {
            $current = TranslationDraft::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($current->status === 'pending') {
                $current->forceFill(['draft_text' => $text, 'status' => 'needs_review'])->save();
            }
        });
    }

    public function approve(TranslationDraft $draft, string $text, User $by): void
    {
        DB::transaction(function () use ($draft, $text, $by) {
            $d = TranslationDraft::whereKey($draft->id)->lockForUpdate()->firstOrFail();
            $f = FormDefinition::whereKey($d->form_definition_id)->lockForUpdate()->firstOrFail();
            if ($d->status !== 'needs_review' || $f->revision !== $d->revision || $this->value($f, $d->path, $d->target_locale) || $this->value($f, $d->path, $d->source_locale) !== $d->source_text) {
                $this->fail('translation');
            }
            $data = $f->only('titles', 'fields');
            data_set($data, $d->path.'.'.$d->target_locale, $text);
            $f->fill($data)->forceFill(['revision' => $f->revision + 1])->save();
            $d->forceFill(['draft_text' => $text, 'status' => 'approved', 'reviewed_by' => $by->id])->save();
            activity('translations')->causedBy($by)->performedOn($d)->event('translation.approved')->log('translation.approved');
        });
    }
}
