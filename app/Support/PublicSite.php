<?php

namespace App\Support;

use App\Enums\ProgramState;
use App\Models\Program;
use Illuminate\Database\Eloquent\Builder;

final class PublicSite
{
    public const PROGRAM_COLUMNS = ['id', 'slug', 'code', 'title', 'summary', 'description', 'state', 'category_id', 'tags', 'extras', 'level', 'age_range', 'sessions_count', 'minutes_per_session', 'weeks', 'waitlist_only'];
    public const PAGES = ['home', 'programs', 'pricing', 'about', 'methodology', 'children', 'teachers', 'faq', 'contact', 'placement', 'verify'];

    public const POLICIES = ['terms', 'attendance', 'pause', 'refunds', 'privacy', 'safeguarding', 'certificates', 'complaints'];

    public static function url(string $path = '', ?string $locale = null): string
    {
        return rtrim(config('app.url'), '/').'/'.($locale ?? app()->getLocale()).($path === '' ? '' : '/'.ltrim($path, '/'));
    }

    public static function programs(): Builder
    {
        return self::listed(Program::query()->select(self::PROGRAM_COLUMNS));
    }

    public static function listed($query)
    {
        return $query->where(fn ($q) => $q->whereIn('state', array_map(fn ($s) => $s->value, array_filter(ProgramState::cases(), fn ($s) => $s->isListed())))
            ->orWhere(fn ($q) => $q->where('state', ProgramState::Approved->value)->where('waitlist_only', true)));
    }

    // No Arabic fallback masquerading as reviewed English/French copy.
    public static function text($model, string $field): string
    {
        return $model->getTranslation($field, app()->getLocale(), false) ?: __('public.copy_pending');
    }
}
