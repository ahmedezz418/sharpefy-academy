<?php

namespace App\Http\Controllers;

use App\Models\FormDefinition;
use App\Models\TranslationDraft;
use App\Services\TranslationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TranslationController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', TranslationDraft::class);

        return Inertia::render('Admin/Translations', ['drafts' => TranslationDraft::latest()->paginate(15), 'forms' => FormDefinition::get(['id', 'titles', 'fields']), 'enabled' => (bool) config('translation.enabled')]);
    }

    public function store(Request $r, TranslationService $s)
    {
        $this->authorize('create', TranslationDraft::class);
        $d = $r->validate(['form_definition_id' => ['required', 'integer', 'exists:form_definitions,id'], 'path' => ['required', 'string', 'max:100'], 'source_locale' => ['required', Rule::in(['ar', 'en', 'fr'])], 'target_locale' => ['required', 'different:source_locale', Rule::in(['ar', 'en', 'fr'])]]);
        $s->request($d);

        return back()->with('status', 'saved');
    }

    public function approve(Request $r, TranslationDraft $draft, TranslationService $s)
    {
        $this->authorize('update', $draft);
        $d = $r->validate(['text' => ['required', 'string', 'max:300']]);
        $s->approve($draft, $d['text'], $r->user());

        return back()->with('status', 'saved');
    }
}
