<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['id', 'user_id', 'event', 'locale', 'url', 'dedupe_key', 'marketing'];

    protected function casts(): array
    {
        return ['delivered' => 'array', 'in_app_at' => 'datetime', 'read_at' => 'datetime', 'marketing' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
