<?php

namespace App\Models;

use App\Jobs\SyncMeeting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSession extends Model
{
    protected $table = 'class_sessions';

    protected $fillable = [
        'cohort_id', 'number', 'starts_at', 'ends_at',
        'meeting_provider', 'meeting_id', 'join_url', 'recording_url',
    ];

    protected static function booted(): void
    {
        static::created(fn ($s) => SyncMeeting::dispatch($s->id));
        static::updated(function ($s) {
            if ($s->wasChanged(['starts_at', 'ends_at', 'status'])) {
                SyncMeeting::dispatch($s->id);
            }
        });
    }

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'actual_started_at'=>'datetime', 'actual_ended_at'=>'datetime'];
    }

    public function cohort(): BelongsTo
    {
        return $this->belongsTo(Cohort::class);
    }

    public function substituteTeacher() { return $this->belongsTo(User::class,'substitute_teacher_id'); }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}
