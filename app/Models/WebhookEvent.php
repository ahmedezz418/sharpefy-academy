<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $fillable = ['gateway', 'event_id', 'type'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }
}
