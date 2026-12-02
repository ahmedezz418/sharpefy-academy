<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exam extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['questions'];

    protected function casts(): array
    {
        return ['questions' => 'array', 'opened_at' => 'datetime', 'closed_at' => 'datetime', 'shuffle_options' => 'boolean'];
    }

    public function cohort() { return $this->belongsTo(Cohort::class); }
    public function attempts() { return $this->hasMany(ExamAttempt::class); }
}
