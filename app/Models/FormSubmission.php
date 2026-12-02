<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormSubmission extends Model
{
    protected $fillable = ['form_definition_id', 'user_id', 'answers', 'schema_snapshot', 'revision'];

    protected $hidden = ['staff_notes'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'schema_snapshot' => 'array', 'assessment_at' => 'datetime'];
    }

    public function form()
    {
        return $this->belongsTo(FormDefinition::class, 'form_definition_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function program()
    {
        return $this->belongsTo(Program::class, 'recommended_program_id');
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
