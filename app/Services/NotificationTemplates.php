<?php

namespace App\Services;

use App\Models\{User, NotificationTemplate};
use Illuminate\Support\Facades\{Gate, Validator};
use Illuminate\Validation\ValidationException;

class NotificationTemplates
{
    public const VARIABLES = ['url', 'site_name'];

    public function validateText(string $subject, string $body): void
    {
        if (str_contains($subject, "\n") || str_contains($subject, "\r") || str_contains($subject.$body, '<') || str_contains($subject.$body, '>')) throw ValidationException::withMessages(['subject' => __('completeness.plain_text')]);
        preg_match_all('/\{([^{}]+)\}/', $subject.$body, $matches);
        if (array_diff($matches[1], self::VARIABLES) || preg_match('/[{}]/', preg_replace('/\{(?:url|site_name)\}/', '', $subject.$body))) throw ValidationException::withMessages(['body' => __('completeness.variables')]);
    }

    public function save(User $u, array $data): NotificationTemplate
    {
        Gate::forUser($u)->authorize('update', NotificationTemplate::class);
        $this->validateText($data['subject'], $data['body']);
        $t = NotificationTemplate::updateOrCreate(['event' => $data['event'], 'locale' => $data['locale']], ['subject' => $data['subject'], 'body' => $data['body']]);
        activity('templates')->causedBy($u)->performedOn($t)->event('template.saved')->log('template.saved');
        return $t;
    }

    public function render(string $event, string $locale, string $url, ?array $override = null): array
    {
        $t = $override ?? NotificationTemplate::where('event', $event)->where('locale', $locale)->first()?->only(['subject', 'body']);
        $subject = $t['subject'] ?? (in_array($event, ['course_question', 'course_answer'], true) ? __('completeness.'.$event, [], $locale) : __('communication.'.$event, [], $locale));
        $body = $t['body'] ?? __('communication.account_message', [], $locale).($event === 'session_reminder' ? "\n".__('communication.session_reminder_hint', [], $locale) : '')."\n{url}";
        $this->validateText($subject, $body);
        $site = app(SiteSettings::class)->publicData($locale)['name'] ?? config('app.name');
        $replace = ['{url}' => $url, '{site_name}' => $site];
        return ['subject' => mb_substr(str_replace(["\r", "\n"], ' ', strtr($subject, $replace)), 0, 255), 'body' => strtr($body, $replace)];
    }

    public function reset(User $u, NotificationTemplate $template): void
    {
        Gate::forUser($u)->authorize('update', NotificationTemplate::class);
        activity('templates')->causedBy($u)->performedOn($template)->event('template.reset')->log('template.reset');
        $template->delete();
    }
}
