<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExamSitting extends Model
{
    protected $table = 'exam_sittings';
    protected $guarded = ['id'];
    protected $hidden = ['questions'];
    protected function casts(): array { return ['questions'=>'array','answers'=>'array','started_at'=>'datetime','expires_at'=>'datetime']; }
    
    
}
