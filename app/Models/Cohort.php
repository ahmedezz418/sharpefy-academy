<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cohort extends Model
{
    protected $fillable = [
        'program_id', 'plan_id', 'teacher_id', 'name', 'capacity', 'timezone', 'weekdays', 'start_time', 'start_date', 'status', 'junior_only',
    ];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'start_date' => 'date:Y-m-d','junior_only'=>'boolean'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassSession::class)->orderBy('number');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function seatsTaken(): int
    {
        return $this->enrollments()->whereIn('status', EnrollmentStatus::seatHolding())->count();
    }
}
