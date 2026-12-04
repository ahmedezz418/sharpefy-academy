<?php

namespace App\Http\Controllers;

use App\Models\{BundleMembership, Invoice, Program};
use App\Services\BundleMemberships;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function index(Request $request, BundleMemberships $memberships)
    {
        return view('memberships.index', [
            'title' => __('membership.account'), 'description' => __('membership.subtitle'),
            'membership' => $memberships->current($request->user()),
            'history' => BundleMembership::where('user_id', $request->user()->id)->latest('id')->limit(20)->get(),
            'courses' => $memberships->courses($request->user())->orderBy('id')->paginate(12),
            'pending' => Invoice::where('user_id', $request->user()->id)->whereNotNull('membership_key')->where('status', 'open')->get(),
        ]);
    }
    public function checkout(Request $request, string $plan, BundleMemberships $memberships)
    {
        $data = $request->validate(['cycle' => ['sometimes', 'in:monthly,yearly'], 'department_id' => [\Illuminate\Validation\Rule::requiredIf($plan === 'pass_pole'), 'nullable', 'integer']]);
        $memberships->invoice($request->user(), $plan, $data['cycle'] ?? 'monthly', isset($data['department_id']) ? (int) $data['department_id'] : null);
        return redirect('/billing');
    }
    public function discard(Request $request, Invoice $invoice)
    {
        abort_unless($invoice->user_id === $request->user()->id && $invoice->membership_key, 403);
        \Illuminate\Support\Facades\DB::transaction(function () use ($invoice) {
            $invoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            abort_unless($invoice->status === 'open' && ! $invoice->payments()->exists(), 409);
            $invoice->forceFill(['status' => 'void'])->save();
        });
        return redirect('/memberships');
    }
    public function admin()
    {
        return view('memberships.admin', ['title' => __('membership.manage'), 'description' => __('membership.assignment'),
            'courses' => Program::orderBy('id')->paginate(30)]);
    }
    public function assign(Request $request, Program $program)
    {
        $data = $request->validate(['tier' => ['nullable', 'integer', 'in:1,2,3']]);
        $program->forceFill(['membership_tier' => $data['tier'] ?? null])->save();
        return back()->with('status', 'saved');
    }
}
