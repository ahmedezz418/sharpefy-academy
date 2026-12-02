<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

class InstructorProfile extends Model
{
    use HasTranslations;
    public array $translatable = ['headline', 'bio', 'qualifications'];
    protected $guarded = ['id', 'approved_at', 'approved_by', 'visibility', 'public_consent', 'consented_at', 'photo_path', 'derivative_path', 'lat', 'lng'];
    protected $hidden = ['photo_path', 'derivative_path'];
    protected function casts(): array
    {
        return ['specialties' => 'array', 'languages' => 'array', 'public_consent' => 'boolean', 'consented_at' => 'datetime', 'approved_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];
    }
    public function user() { return $this->belongsTo(User::class); }
    public function scopePubliclyVisible($q)
    {
        return $q->where('visibility', 'public')->where('public_consent', true)->whereNotNull('approved_at')
            ->whereHas('user', fn ($q) => $q->where('status', 'approved')->whereNull('guardian_id')->role('teacher'));
    }
}
