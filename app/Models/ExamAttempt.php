<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamAttempt extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $hidden = ['review'];

    protected function casts(): array
    {
        return ['review' => 'array', 'submitted_at' => 'datetime', 'passed' => 'boolean'];
    }

    public function exam() { return $this->belongsTo(Exam::class); }
    public function student() { return $this->belongsTo(User::class, 'student_id'); }
}
