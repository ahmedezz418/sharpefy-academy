<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WorkspaceBulkReview extends Model
{
    public $incrementing = false;
    protected $keyType = 'string';
    protected $guarded = [];
    protected function casts(): array { return ['payload' => 'array', 'expires_at' => 'datetime', 'used_at' => 'datetime']; }
}
