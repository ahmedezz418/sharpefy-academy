<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TranslationDraft extends Model
{
    protected $fillable = ['form_definition_id', 'revision', 'path', 'source_locale', 'target_locale', 'source_text'];

    public function form()
    {
        return $this->belongsTo(FormDefinition::class, 'form_definition_id');
    }
}
