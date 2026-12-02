<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcademicReport extends Model
{
    protected $table = 'academic_reports';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['month'=>'date','review_on'=>'date','approved_at'=>'datetime','snapshot'=>'array']; }
    public function setMonthAttribute($value): void { $this->attributes['month']=\Carbon\Carbon::parse($value)->toDateString(); }
    public function enrollment() { return $this->belongsTo(Enrollment::class); }
    
}
