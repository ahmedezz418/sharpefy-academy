<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContentPage extends Model
{
    protected $fillable = ['slug', 'version', 'titles', 'bodies', 'author_id'];
    protected function casts(): array { return ['titles' => 'array', 'bodies' => 'array', 'published_at' => 'datetime']; }
}
