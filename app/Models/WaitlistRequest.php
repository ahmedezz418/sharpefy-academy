<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistRequest extends Model
{
    protected $fillable = ['program_id', 'user_id', 'student_id'];
}
