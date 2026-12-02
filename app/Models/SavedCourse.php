<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedCourse extends Model
{
    protected $fillable = ['program_id', 'student_id'];
}
