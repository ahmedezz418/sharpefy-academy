<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConsentRecord extends Model
{
    protected $fillable = ['user_id', 'subject_id', 'form_submission_id', 'purpose', 'policy_version', 'accepted'];

    protected function casts(): array
    {
        return ['accepted' => 'boolean'];
    }
}
