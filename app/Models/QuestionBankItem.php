<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionBankItem extends Model
{
    protected $table = 'question_bank_items';
    protected $guarded = ['id'];
    
    protected function casts(): array { return ['question'=>'array']; }
    
    public function cohort() { return $this->belongsTo(Cohort::class); }
}
