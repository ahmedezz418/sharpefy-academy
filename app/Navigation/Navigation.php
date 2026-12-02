<?php

namespace App\Navigation;

use App\Models\FormSubmission;
use App\Models\Message;
use App\Models\Payment;
use App\Models\User;

class Navigation
{
    public function for(?User $user): array
    {
        if (! $user?->isApproved()) {
            return [];
        }
        $needsTwoFactor = $user->needsStaffTwoFactor() && ! $user->hasEnabledTwoFactorAuthentication();
        $groups = [];
        foreach (config('navigation') as $key => $items) {
            $visible = [];
            foreach ($items as $item) {
                $custom = \App\Support\StaffPermissions::custom($user);
                $permission = $item['permission'] ?? \App\Support\StaffPermissions::screen($item['href']);
                $roleAllowed = $user->hasAnyRole($item['roles']) || ($custom && empty($item['strict_roles']) && in_array('admin', $item['roles'], true));
                if (! $roleAllowed || ($custom && $permission && ! $user->staffCan($permission)) || ($item['adult'] && $user->isChild()) || ($needsTwoFactor && $item['key'] !== 'security')) {
                    continue;
                }
                $visible[] = [
                    'key' => $item['key'], 'href' => $item['href'], 'icon' => $item['icon'],
                    'action' => $item['key'] === 'assistant' ? 'assistant.open' : null,
                    'permission' => ['roles' => $item['roles'], 'adult' => $item['adult'], 'staff_permission' => $permission],
                    'label' => __('redesign.nav_'.$item['key']), 'labels' => $this->labels('nav_'.$item['key']),
                    'keywords' => array_values($item['keywords'] ?? $this->labels('nav_'.$item['key'])),
                    'keywords_by_locale' => $item['keywords'] ?? $this->labels('nav_'.$item['key']),
                    'badge_source' => $item['badge'], 'badge' => $this->badge($item['badge'], $user),
                ];
            }
            if ($visible) {
                $groups[] = ['key' => $key, 'label' => __('redesign.group_'.$key), 'labels' => $this->labels('group_'.$key), 'items' => $visible];
            }
        }

        return $groups;
    }

    private function labels(string $key): array
    {
        return collect(['ar', 'en', 'fr'])->mapWithKeys(fn ($locale) => [$locale => __('redesign.'.$key, [], $locale)])->all();
    }

    private function badge(?string $source, User $user): ?int
    {
        return match ($source) {
            'pending_approvals' => $user->staffCan('users.manage') ? User::where('status', 'pending')->count() : null,
            'awaiting_transfers' => $user->staffCan('payments.manage') ? Payment::where('gateway', 'bank_transfer')->where('status', 'processing')->count() : null,
            'open_requests' => $user->staffCan('forms.manage') ? FormSubmission::whereIn('status', ['new', 'reviewing'])->count() : null,
            'pending_reviews' => $user->staffCan('reviews.manage') ? \App\Models\CourseReview::where('status', 'pending')->count() : null,
            'pending_instructor_profiles' => $user->staffCan('instructors.manage') ? \App\Models\InstructorProfile::whereNull('approved_at')->where('public_consent', true)->whereHas('user', fn ($q) => $q->where('status', 'approved')->whereNull('guardian_id')->role('teacher'))->count() : null,
            'unread_messages' => Message::where('user_id', $user->id)->whereNull('read_at')->whereNotNull('in_app_at')->count(),
            default => null,
        };
    }
}
