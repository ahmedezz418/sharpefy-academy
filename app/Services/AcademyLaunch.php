<?php

namespace App\Services;

use App\Models\FounderSeat;
use App\Models\Program;
use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AcademyLaunch
{
    public function settings(): array
    {
        return Setting::where('key', 'academy_launch')->value('value') ?? [];
    }

    public function opening(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->settings()['opening_date'] ?? config('academy.opening_date'))->setTimezone('Europe/London');
    }

    public function isOpen(): bool
    {
        return (bool) ($this->settings()['force_open'] ?? false) || now()->greaterThanOrEqualTo($this->opening());
    }

    public function programmeOpen(Program $p): bool
    {
        return $p->programme_type && $this->isOpen() && $p->opening_at && now()->greaterThanOrEqualTo($p->opening_at)
            && $p->content_approved_at && $p->lessons()->where('status', 'published')->exists();
    }

    public function founder(User $user): FounderSeat
    {
        abort_unless($user->isApproved() && $user->hasRole('student') && ! $user->isChild(), 403);

        return DB::transaction(function () use ($user) {
            SettingLock::lock();
            if ($seat = FounderSeat::where('user_id', $user->id)->first()) {
                return $seat;
            }
            $number = (int) FounderSeat::max('number') + 1;
            abort_if($number > config('academy.founder_cap'), 409, __('academy.sold_out'));
            $start = now()->greaterThan($this->opening()) ? now() : $this->opening();

            return FounderSeat::create(['number' => $number, 'user_id' => $user->id, 'starts_at' => $start, 'trial_ends_at' => $start->copy()->addMonthNoOverflow(), 'promotion_ends_at' => $start->copy()->addMonthsNoOverflow(13)]);
        });
    }
}
