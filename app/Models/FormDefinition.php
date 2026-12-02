<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormDefinition extends Model
{
    protected $fillable = ['slug', 'titles', 'fields'];

    protected function casts(): array
    {
        return ['titles' => 'array', 'fields' => 'array'];
    }

    public function submissions()
    {
        return $this->hasMany(FormSubmission::class);
    }
}
