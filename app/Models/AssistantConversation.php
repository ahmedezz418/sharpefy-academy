<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistantConversation extends Model
{
    protected $fillable = ['user_id', 'role', 'provider'];

    protected $hidden = ['turns'];

    protected function casts(): array
    {
        return ['turns' => 'encrypted:array'];
    }
}
