<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrganizationRequest extends Model
{
    protected $guarded = ['id', 'status', 'approved_at'];

    protected $hidden = ['proof_path'];

    protected function casts(): array
    {
        return ['impact' => 'boolean', 'approved_at' => 'datetime', 'access_until' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
