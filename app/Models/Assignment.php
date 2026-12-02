<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    protected $fillable = ['cohort_id', 'student_id', 'title', 'instructions', 'due_at'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime'];
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }
}
