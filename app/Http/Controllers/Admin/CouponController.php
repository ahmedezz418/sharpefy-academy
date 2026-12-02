<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\FormSubmission;
use App\Models\User;
use App\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Coupon::class);

        return Inertia::render('Admin/Coupons', [
            'coupons' => Coupon::query()->with('user:id,name')->latest('id')->limit(200)->get()->map(fn (Coupon $c) => [
                'id' => $c->id, 'code' => $c->code, 'kind' => $c->kind,
                'percent_off' => $c->percent_off, 'amount_off_cents' => $c->amount_off_cents,
                'redeemed_count' => $c->redeemed_count, 'max_redemptions' => $c->max_redemptions,
                'valid_until' => $c->valid_until?->toDateString(), 'active' => $c->active,
                'user' => $c->user?->name,
            ]),
        ]);
    }

    public function store(Request $request, CouponService $service): RedirectResponse
    {
        $this->authorize('create', Coupon::class);
        $data = $this->couponData($request);
        $service->create($data, $request->user());

        return back()->with('status', 'saved');
    }

    private function couponData(Request $request, ?FormSubmission $submission = null): array
    {
        $code = $request->input('code');
        if (is_string($code)) {
            $request->merge(['code' => strtoupper(trim($code))]);
        }

        return $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/i', Rule::unique('coupons', 'code')->ignore($submission?->coupon_id)],
            'kind' => [$submission ? 'sometimes' : 'required', Rule::in(['promo', 'supported_seat'])],
            'percent_off' => ['nullable', 'integer', 'between:1,100', 'required_without:amount_off'],
            'amount_off' => ['nullable', 'numeric', 'min:0.01', 'max:100000', 'required_without:percent_off', 'prohibited_with:percent_off'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'valid_until' => [$submission ? 'required' : 'nullable', 'date', 'after:today'],
            'user_id' => [$submission ? 'required' : 'nullable', 'integer', 'exists:users,id', 'required_if:kind,supported_seat'],
        ]);
    }

    public function people(Request $request)
    {
        $this->authorize('viewAny', Coupon::class);
        $d = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = trim($d['q'] ?? '');

        return response()->json(strlen($q) < 2 ? [] : User::query()->where('status', 'approved')->where(fn ($w) => $w->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'))->limit(20)->get(['id', 'name', 'email']));
    }

    public function support(Request $request, FormSubmission $submission, CouponService $service): RedirectResponse
    {
        $this->authorize('update', $submission);
        $data = $this->couponData($request, $submission);
        unset($data['kind'], $data['max_redemptions']);
        $service->support($submission, $data, $request->user());

        return back()->with('status', 'saved');
    }

    public function toggle(Request $request, Coupon $coupon): RedirectResponse
    {
        $this->authorize('update', $coupon);
        app(CouponService::class)->toggle($coupon, $request->user());

        return back()->with('status', 'saved');
    }
}
