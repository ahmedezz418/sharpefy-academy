<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = ['class_session_id', 'student_id', 'manual', 'joined_at', 'left_at'];

    public function session()
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }
}
