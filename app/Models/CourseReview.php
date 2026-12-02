<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseReview extends Model
{
    protected $fillable = ['program_id', 'student_id', 'rating', 'body'];
    public function student() { return $this->belongsTo(User::class, 'student_id'); }
    public function program() { return $this->belongsTo(Program::class); }
    public function scopePubliclyVisible($q) { return $q->where('status', 'approved')->whereHas('student', fn ($q) => $q->whereNull('guardian_id')->where('status', 'approved')->role('student')); }
}
