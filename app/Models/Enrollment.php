<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    protected $fillable = ['cohort_id', 'student_id', 'enrolled_by', 'status'];

    protected function casts(): array { return ['access_expires_at' => 'datetime']; }

    protected static function booted(): void
    {
        // Every service activation passes through model save; resuming never extends a window.
        static::saving(function ($seat) {
            if ($seat->isDirty('status') && $seat->status === 'active' && ! $seat->access_expires_at) {
                $days = $seat->cohort?->program?->access_days;
                if ($days) $seat->access_expires_at = now()->addDays($days);
            }
        });
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function academicInterventions() { return $this->hasMany(AcademicIntervention::class); }
}
