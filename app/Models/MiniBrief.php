<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MiniBrief extends Model
{
    protected $guarded = ['id', 'status'];

    protected $hidden = ['email', 'token_hash', 'attachment', 'access_url'];

    protected function casts(): array
    {
        return ['email' => 'encrypted', 'access_url' => 'encrypted', 'consented_at' => 'datetime', 'delivered_at' => 'datetime', 'submitted_at' => 'datetime', 'feedback_delivered_at' => 'datetime'];
    }

    public function review()
    {
        return $this->belongsTo(AiAgentReview::class, 'ai_agent_review_id');
    }
}
