<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SkillObservation extends Model
{
    protected $table = 'skill_observations';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['observed_on'=>'date','level'=>'integer']; }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    public function skill() { return $this->belongsTo(AcademicSkill::class, 'academic_skill_id'); }
}
