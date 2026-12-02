<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Lesson extends Model
{
    use HasTranslations;

    public array $translatable = ['title'];

    protected $fillable = ['program_id', 'unit', 'position', 'title', 'kind', 'body', 'video_url'];

    protected function casts(): array { return ['free_preview' => 'boolean', 'duration_minutes' => 'integer']; }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function files()
    {
        return $this->hasMany(LessonFile::class);
    }

    public function courseUnit()
    {
        return $this->belongsTo(CourseUnit::class);
    }
}
