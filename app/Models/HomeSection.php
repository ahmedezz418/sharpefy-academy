<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    protected $fillable = ['kind', 'content', 'selection', 'position', 'enabled'];
    protected function casts(): array { return ['content' => 'array', 'selection' => 'array', 'enabled' => 'boolean', 'approved_at' => 'datetime']; }
}
