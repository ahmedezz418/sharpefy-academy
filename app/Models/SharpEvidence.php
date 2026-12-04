<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SharpEvidence extends Model
{
    protected $table = 'sharp_evidence';

    protected $guarded = ['id', 'status', 'reviewed_by', 'reviewed_at', 'sharp_edge'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'sharp_edge' => 'boolean'];
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
