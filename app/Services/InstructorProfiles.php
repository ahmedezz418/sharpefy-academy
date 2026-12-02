<?php

namespace App\Services;

use App\Geocoding\Geocoder;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class InstructorProfiles
{
    public function save(User $actor, array $data): InstructorProfile
    {
        Gate::forUser($actor)->authorize('create', InstructorProfile::class);
        $city = isset($data['city']) ? app(Geocoder::class)->city($data['city']) : null;
        if (isset($data['city']) && (! $city || $city['country'] !== $data['country'])) throw ValidationException::withMessages(['city' => __('discovery.invalid_city')]);
        return DB::transaction(function () use ($actor, $data, $city) {
            User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $p = InstructorProfile::where('user_id', $actor->id)->lockForUpdate()->first() ?? new InstructorProfile(['user_id' => $actor->id]);
            $p->fill(array_intersect_key($data, array_flip(['slug', 'display_name', 'headline', 'bio', 'qualifications', 'specialties', 'languages', 'experience_years'])));
            if ($city) { $p->city = $city['id']; $p->country = $city['country']; $p->lat = round($city['lat'], 2); $p->lng = round($city['lng'], 2); }
            if (array_key_exists('public_consent', $data)) {
                $p->public_consent = $data['public_consent'];
                $p->consented_at = $p->public_consent ? ($p->consented_at ?? now()) : null;
            }
            $p->approved_at = null; $p->approved_by = null; $p->visibility = 'hidden';
            $p->save();
            activity('instructors')->causedBy($actor)->performedOn($p)->event('profile.saved')->log('profile.saved');
            return $p;
        });
    }
    public function incomplete(?InstructorProfile $p): bool
    {
        return ! $p || ! $p->city || ! $p->country || ! $p->public_consent || ! $p->display_name || ! $p->languages || ! $p->specialties ||
            collect(['ar', 'en', 'fr'])->contains(fn ($l) => ! filled($p->getTranslation('headline', $l, false)) || ! filled($p->getTranslation('bio', $l, false)));
    }
    public function moderate(User $actor, InstructorProfile $profile, string $action): InstructorProfile
    {
        Gate::forUser($actor)->authorize('moderate', $profile);
        return DB::transaction(function () use ($actor, $profile, $action) {
            $p = InstructorProfile::whereKey($profile->id)->lockForUpdate()->firstOrFail();
            if ($action === 'approve' && ($this->incomplete($p) || ! $p->user->isApproved() || ! $p->user->hasRole('teacher') || $p->user->isChild())) throw ValidationException::withMessages(['profile' => __('discovery.profile_incomplete')]);
            $p->visibility = $action === 'approve' ? 'public' : 'hidden';
            $p->approved_at = $action === 'approve' ? now() : null;
            $p->approved_by = $action === 'approve' ? $actor->id : null;
            $p->save();
            activity('instructors')->causedBy($actor)->performedOn($p)->event('profile.'.$action)->log('profile.'.$action);
            return $p;
        });
    }
}
