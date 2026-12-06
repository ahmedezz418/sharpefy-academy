<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiAgentConfig extends Model
{
    protected $fillable = [
        'name',
        'role_type',
        'pole_code',
        'pole_label',
        'color',
        'catchphrase_fr',
        'catchphrase_en',
        'enabled',
        'auto_send_simple',
        'system_prompt',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'auto_send_simple' => 'boolean',
        ];
    }
}
