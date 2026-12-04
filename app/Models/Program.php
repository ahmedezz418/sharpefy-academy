<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\ProgramState;
use App\Services\CourseBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use Spatie\Translatable\HasTranslations;

class Program extends Model
{
    use HasTranslations;

    public array $translatable = ['title', 'summary', 'description'];

    protected $hidden = ['cover_path', 'catalogue_baseline'];

    protected $fillable = [
        'category_id', 'tags', 'extras', 'access_days', 'code', 'slug', 'department_id', 'title', 'summary', 'description', 'level', 'age_range',
        'sessions_count', 'minutes_per_session', 'weeks', 'waitlist_only', 'prerequisites', 'content', 'staff_notes',
    ];

    // `state` is deliberately not fillable: it only changes through transitionTo().
    protected function casts(): array
    {
        return [
            'catalogue_baseline' => 'array',
            'opening_at' => 'datetime', 'content_approved_at' => 'datetime',
            'tags' => 'array', 'extras' => 'array', 'access_days' => 'integer',
            'waitlist_only' => 'boolean',
            'prerequisites' => 'array',
            'content' => 'array',
            'staff_notes' => 'array',
            'state' => ProgramState::class,
            'builder_managed' => 'boolean',
            'builder_revision' => 'integer',
        ];
    }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function cohorts(): HasMany
    {
        return $this->hasMany(Cohort::class);
    }

    public function plans(): HasMany
    {
        return $this->hasMany(Plan::class);
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    public function lessonProgress(): HasMany
    {
        return $this->hasMany(LessonProgress::class);
    }

    public function transitionTo(ProgramState $target): void
    {
        if (! $this->state->canMoveTo($target)) {
            throw new \DomainException("A program cannot move from {$this->state->value} to {$target->value}.");
        }

        if ($this->builder_managed && $target === ProgramState::RegistrationOpen && ! app(CourseBuilder::class)->readiness($this)['ready']) {
            throw ValidationException::withMessages(['readiness' => __('redesign.not_ready')]);
        }
        if ($this->builder_managed && $target === ProgramState::Draft && $this->cohorts()->whereHas('enrollments', fn ($q) => $q->whereIn('status', EnrollmentStatus::seatHolding()))->exists()) {
            throw ValidationException::withMessages(['state' => __('redesign.course_in_use')]);
        }

        $this->forceFill(['state' => $target])->save();
    }
}
