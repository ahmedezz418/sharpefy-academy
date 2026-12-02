<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicSkill extends Model
{
    protected $table = 'academic_skills';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['active'=>'boolean']; }
    
    public function program() { return $this->belongsTo(Program::class); }
}
