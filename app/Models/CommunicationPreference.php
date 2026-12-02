<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunicationPreference extends Model
{
    protected $fillable = ['user_id', 'channels', 'marketing'];

    protected function casts(): array
    {
        return ['channels' => 'array', 'marketing' => 'boolean'];
    }
}
