<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Coupon extends Model
{
    protected $fillable = ['code', 'kind', 'percent_off', 'amount_off_cents', 'max_redemptions', 'valid_until', 'user_id', 'active'];

    protected function casts(): array
    {
        return ['valid_until' => 'datetime', 'active' => 'boolean'];
    }

    /** The discount this coupon gives on a price, never more than the price. */
    public function discountFor(int $subtotalCents): int
    {
        $off = $this->percent_off !== null
            ? intdiv($subtotalCents * $this->percent_off, 100)
            : (int) $this->amount_off_cents;

        return min($subtotalCents, max(0, $off));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
