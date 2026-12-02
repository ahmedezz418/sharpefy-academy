<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = ['invoice_id', 'gateway', 'amount_cents', 'currency', 'external_id', 'checkout_url', 'idempotency_key', 'meta'];

    // status, refunded_cents and confirmation fields are written only by PaymentService.
    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'meta' => 'array', 'confirmed_at' => 'datetime'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
