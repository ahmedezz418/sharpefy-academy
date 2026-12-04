<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FounderSeat extends Model
{
    protected $primaryKey = 'number';

    public $incrementing = false;

    protected $guarded = ['status'];

    protected function casts(): array
    {
        return ['activated_at' => 'datetime', 'starts_at' => 'datetime', 'trial_ends_at' => 'datetime', 'promotion_ends_at' => 'datetime', 'reminder_sent_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
