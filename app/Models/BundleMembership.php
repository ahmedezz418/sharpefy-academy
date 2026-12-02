<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BundleMembership extends Model
{
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }
    public function invoice() { return $this->belongsTo(Invoice::class); }
}
