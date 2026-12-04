<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class CareerPath extends Model
{
    use HasTranslations;

    protected $fillable = ['code', 'name', 'program_codes', 'start_level', 'end_level'];

    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['program_codes' => 'array'];
    }

    public function programs()
    {
        return Program::whereIn('code', $this->program_codes ?? []);
    }

    public function priceCents(): ?int
    {
        $codes = $this->program_codes ?? [];
        $programs = $this->programs()->get();
        if (! $codes || $programs->count() !== count($codes) || $programs->contains(fn ($p) => $p->price_cents === null)) {
            return null;
        }

        return (int) round($programs->sum('price_cents') * .8);
    }
}
