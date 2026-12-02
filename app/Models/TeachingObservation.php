<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeachingObservation extends Model
{
    protected $table = 'teaching_observations';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['ratings'=>'array','review_on'=>'date']; }
    public function session() { return $this->belongsTo(ClassSession::class, 'class_session_id'); }
    
    
}
