<?php

namespace App\Http\Controllers;

use App\Models\{Setting, HomeSection, ContentPage, NotificationTemplate};
use App\Services\{SiteSettings, SiteEditor, NotificationTemplates, CommunicationService};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiteEditorController extends Controller
{
    private function pageRules(): array {
        $r = ['titles' => ['required', 'array:ar,en,fr'], 'bodies' => ['required', 'array:ar,en,fr']];
        foreach (['ar', 'en', 'fr'] as $l) { $r['titles.'.$l] = ['present', 'nullable', 'string', 'max:255']; $r['bodies.'.$l] = ['present', 'nullable', 'string', 'max:40000']; }
        return $r;
    }
    private function templateRules(): array { return ['event' => ['required', Rule::in(CommunicationService::EVENTS)], 'locale' => ['required', Rule::in(['ar', 'en', 'fr'])], 'subject' => ['required', 'string', 'max:255'], 'body' => ['required', 'string', 'max:10000']]; }
    public function settings(Request $r, SiteSettings $s) {
        $this->authorize('update', Setting::class);
        if ($r->isMethod('PUT')) { $d = $r->validate(['values' => ['required', 'array']]); $s->save($r->user(), $d['values']); }
        return \App\Support\AdminScreen::respond($r, 'Settings', ['registry' => SiteSettings::REGISTRY, 'values' => $s->all()], ['update' => $r->user()->can('update', Setting::class)]);
    }
    public function home(Request $r, SiteEditor $s) {
        $this->authorize('update', HomeSection::class);
        if ($r->isMethod('PUT')) {
            $d = $r->validate(['sections' => ['present', 'array', 'max:30'], 'sections.*' => ['array:kind,content,selection,enabled,copy_approved'], 'sections.*.kind' => ['required', Rule::in(SiteEditor::KINDS)],
                'sections.*.enabled' => ['required', 'boolean'], 'sections.*.copy_approved' => ['required', 'boolean'], 'sections.*.content' => ['present', 'array:ar,en,fr'],
                'sections.*.content.*' => ['array:title,body,button_label,button_path'], 'sections.*.content.*.title' => ['nullable', 'string', 'max:255'], 'sections.*.content.*.body' => ['nullable', 'string', 'max:5000'],
                'sections.*.content.*.button_label' => ['nullable', 'string', 'max:100'], 'sections.*.content.*.button_path' => ['nullable', 'string', 'max:255', 'regex:~^/(?!/)[a-zA-Z0-9/_-]*$~'],
                'sections.*.selection' => ['present', 'array', 'max:50'], 'sections.*.selection.*' => ['integer', 'min:1', 'distinct']]);
            foreach ($d['sections'] as $row) if ($row['enabled']) foreach (['ar','en','fr'] as $l) \Illuminate\Support\Facades\Validator::make($row, ['content.'.$l.'.title' => ['required', 'string']])->validate();
            $s->home($r->user(), $d['sections']);
        }
        return \App\Support\AdminScreen::respond($r, 'HomeSections', ['kinds' => SiteEditor::KINDS, 'sections' => HomeSection::orderBy('position')->get()], ['update' => $r->user()->can('update', HomeSection::class)]);
    }
    public function pages(Request $r) {
        $this->authorize('update', ContentPage::class);
        $d = $r->validate(['slug' => ['nullable', Rule::in([...SiteEditor::PAGES, ...\App\Support\PublicSite::POLICIES])], 'page' => ['nullable', 'integer', 'between:1,10000']]);
        return \App\Support\AdminScreen::respond($r, 'Pages', ContentPage::when($d['slug'] ?? null, fn ($q, $slug) => $q->where('slug', $slug))->latest('id')->paginate(20), [
            'create' => $r->user()->can('update', ContentPage::class), 'update' => $r->user()->can('update', ContentPage::class),
            'publish' => $r->user()->can('publish', ContentPage::class), 'approvePolicy' => $r->user()->hasRole('super_admin'),
        ]);
    }
    public function draft(Request $r, string $slug, SiteEditor $s) { $this->authorize('update', ContentPage::class); return response()->json($s->draft($r->user(), $slug, $r->validate($this->pageRules() + ['status' => ['prohibited'], 'owner_approved' => ['prohibited']])), 201); }
    public function publish(Request $r, ContentPage $page, SiteEditor $s) { $this->authorize('publish', $page); $d = $r->validate(['owner_approved' => ['required', 'boolean']]); return response()->json($s->publish($r->user(), $page, $d['owner_approved'])); }
    public function templates(Request $r, NotificationTemplates $s) {
        $this->authorize('update', NotificationTemplate::class);
        if ($r->isMethod('PUT')) return response()->json($s->save($r->user(), $r->validate($this->templateRules())));
        $allowed = $r->user()->can('update', NotificationTemplate::class);
        return \App\Support\AdminScreen::respond($r, 'NotificationTemplates', ['events' => CommunicationService::EVENTS, 'variables' => NotificationTemplates::VARIABLES, 'templates' => NotificationTemplate::orderBy('event')->get()], ['update' => $allowed, 'preview' => $allowed, 'reset' => $allowed]);
    }
    public function preview(Request $r, NotificationTemplates $s) {
        $this->authorize('update', NotificationTemplate::class); $d = $r->validate($this->templateRules());
        return response()->json($s->render($d['event'], $d['locale'], '/messages', $d));
    }
    public function resetTemplate(Request $r, NotificationTemplate $template, NotificationTemplates $s) { $s->reset($r->user(), $template); return response()->json(['reset' => true]); }
}
