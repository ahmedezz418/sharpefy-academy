<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use HasTranslations;

    public array $translatable = ['name', 'description'];
    protected $fillable = ['parent_id', 'department_id', 'slug', 'name', 'description', 'icon_key', 'colour', 'position', 'active', 'show_on_home', 'featured'];
    protected $hidden = ['image_path', 'catalogue_baseline'];

    protected function casts(): array
    {
        return ['catalogue_baseline' => 'array', 'active' => 'boolean', 'show_on_home' => 'boolean', 'featured' => 'boolean'];
    }

    public function programs() { return $this->hasMany(Program::class); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }
}
