<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicIntervention extends Model
{
    protected $table = 'academic_interventions';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['review_on'=>'date']; }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    
}
