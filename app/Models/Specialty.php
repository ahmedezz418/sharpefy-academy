<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Specialty extends Model
{
    use HasTranslations;

    protected $fillable = ['department_id', 'code', 'name'];

    public array $translatable = ['name'];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function programs()
    {
        return $this->hasMany(Program::class);
    }
}
