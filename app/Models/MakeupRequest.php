<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MakeupRequest extends Model
{
    protected $table = 'makeup_requests';
    protected $guarded = ['id'];
    
    protected function casts(): array { return []; }
    
    public function session() { return $this->belongsTo(ClassSession::class, 'class_session_id'); }
}
