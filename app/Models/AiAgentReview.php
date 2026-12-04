<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiAgentReview extends Model
{
    protected $fillable = [
        'learner_id',
        'program_id',
        'agent_name',
        'submission_summary',
        'ai_draft',
        'final_reply',
        'status',
        'escalation_reason',
        'due_at',
        'reviewed_by',
        'reviewed_at',
        'sent_at',
        'api_meta',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'sent_at' => 'datetime',
            'api_meta' => 'array',
        ];
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'learner_id');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['pending_review', 'escalated_human'], true);
    }

    public function hoursElapsed(): float
    {
        return round($this->created_at ? $this->created_at->diffInMinutes(now()) / 60 : 0, 1);
    }

    /** Red alert triggers at 36h out of the 48h maximum SLA. */
    public function isRedAlert(): bool
    {
        return $this->isOpen() && $this->hoursElapsed() >= 36.0;
    }
}
