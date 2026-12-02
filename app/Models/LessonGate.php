<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonGate extends Model
{
    protected $table = 'lesson_gates';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['requirements'=>'array']; }
    public function lesson() { return $this->belongsTo(Lesson::class); }
    
    
}
