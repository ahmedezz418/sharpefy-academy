<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseQuestion extends Model
{
    protected $fillable = ['program_id', 'student_id', 'question'];
    protected function casts(): array { return ['faq' => 'array', 'published' => 'boolean']; }
    public function program() { return $this->belongsTo(Program::class); }
}
