<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LearningPlan extends Model
{
    protected $table = 'learning_plans';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['review_on'=>'date']; }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    
}
