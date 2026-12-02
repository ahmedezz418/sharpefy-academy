<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningLog extends Model
{
    protected $fillable = ['class_session_id', 'student_id', 'topic', 'task', 'note', 'review_date'];

    public function session()
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }
}
