<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Translatable\HasTranslations;

class Plan extends Model
{
    use HasTranslations;

    public array $translatable = ['name'];

    protected $fillable = ['program_id', 'name', 'price_cents', 'currency', 'sessions_per_month', 'group_size', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
