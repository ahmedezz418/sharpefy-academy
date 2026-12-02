<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssistantBudget extends Model
{
    protected $primaryKey = 'month';

    public $incrementing = false;

    public $timestamps = false;

    protected $keyType = 'string';

    protected $guarded = ['*'];
}
