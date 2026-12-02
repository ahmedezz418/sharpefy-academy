<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherAvailability extends Model
{
    protected $table = 'teacher_availabilities';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['weekday'=>'integer']; }
    public function setStartsAtAttribute($value): void { $this->attributes['starts_at']=strlen($value)===5?$value.':00':$value; }
    public function setEndsAtAttribute($value): void { $this->attributes['ends_at']=strlen($value)===5?$value.':00':$value; }
    
    
}
