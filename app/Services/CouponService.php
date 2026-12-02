<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function create(array $d, User $by): Coupon
    {
        $c = Coupon::create(['code' => strtoupper($d['code']), 'kind' => $d['kind'], 'percent_off' => $d['percent_off'] ?? null,
            'amount_off_cents' => isset($d['amount_off']) && empty($d['percent_off']) ? (int) round($d['amount_off'] * 100) : null,
            'max_redemptions' => $d['max_redemptions'] ?? null, 'valid_until' => $d['valid_until'] ?? null, 'user_id' => $d['user_id'] ?? null]);
        activity('coupons')->causedBy($by)->performedOn($c)->event('coupon.created')->log('coupon.created');

        return $c;
    }

    public function toggle(Coupon $c, User $by): void
    {
        $c->update(['active' => ! $c->active]);
        activity('coupons')->causedBy($by)->performedOn($c)->event('coupon.toggled')->log('coupon.toggled');
    }

    public function support(FormSubmission $s, array $d, User $by): Coupon
    {
        return DB::transaction(function () use ($s, $d, $by) {
            $s = FormSubmission::whereKey($s->id)->lockForUpdate()->firstOrFail();
            if ($s->form->kind !== 'support' || ! $s->user_id) {
                abort(422);
            }
            if ($s->coupon_id) {
                return $s->coupon;
            }
            if ($s->status === 'rejected') {
                throw ValidationException::withMessages(['status' => __('forms.invalid')]);
            }
            $recipient = User::findOrFail($d['user_id']);
            if ($recipient->id !== $s->user_id && $recipient->guardian_id !== $s->user_id) {
                throw ValidationException::withMessages(['user_id' => __('forms.invalid')]);
            }
            $coupon = $this->create($d + ['kind' => 'supported_seat', 'max_redemptions' => 1], $by);
            $s->forceFill(['status' => 'approved', 'coupon_id' => $coupon->id])->save();
            app(CommunicationService::class)->send($s->user, 'placement_result', '/requests/'.$s->id, 'support:'.$s->id);
            activity('forms')->causedBy($by)->performedOn($s)->event('support.approved')->log('support.approved');

            return $coupon;
        });
    }
}
