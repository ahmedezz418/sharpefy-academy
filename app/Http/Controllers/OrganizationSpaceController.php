<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\OrganizationRequest;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganizationSpaceController extends Controller
{
    private function owned(Request $r, OrganizationRequest $organization): void
    {
        abort_unless($organization->user_id === $r->user()->id && ! $r->user()->isChild(), 403);
    }

    public function index(Request $r)
    {
        $requests = OrganizationRequest::where('user_id', $r->user()->id)->with('user')->get();
        $members = DB::table('academy_space_members')->join('users', 'users.id', '=', 'academy_space_members.user_id')->whereIn('organization_request_id', $requests->pluck('id'))->get(['academy_space_members.id', 'organization_request_id', 'users.name', 'users.email', 'accepted_at']);

        return response()->view('academy.space', ['title' => __('academy.organizations'), 'description' => __('academy.organization_note'), 'publicPath' => 'spaces', 'noindex' => true, 'requests' => $requests, 'members' => $members])->header('Cache-Control', 'private,no-store');
    }

    public function add(Request $r, OrganizationRequest $organization)
    {
        $this->owned($r, $organization);
        $d = $r->validate(['email' => 'required|email:rfc']);
        DB::transaction(function () use ($organization, $d) {
            $locked = OrganizationRequest::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'approved' && in_array($locked->kind, ['access', 'space'], true), 403);
            $user = User::where('email', strtolower($d['email']))->first();
            if (! $user || ! $user->isApproved() || ! $user->hasRole('student') || $user->isChild()) {
                return;
            }
            if (DB::table('academy_space_members')->where('organization_request_id', $locked->id)->where('user_id', $user->id)->exists()) {
                return;
            }
            abort_if(DB::table('academy_space_members')->where('organization_request_id', $locked->id)->count() >= $locked->learners, 409);
            DB::table('academy_space_members')->insert(['organization_request_id' => $locked->id, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('status', __('academy.save'));
    }

    public function remove(Request $r, OrganizationRequest $organization, int $member)
    {
        $this->owned($r, $organization);
        DB::table('academy_space_members')->where('organization_request_id', $organization->id)->where('id', $member)->delete();

        return back();
    }

    public function invoice(Request $r, OrganizationRequest $organization)
    {
        // Only paid invoices or a reviewed launch trial create catalogue entitlement.
        $this->owned($r, $organization);
        DB::transaction(function () use ($organization) {
            $org = OrganizationRequest::whereKey($organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($org->status === 'approved', 403);
            abort_if($org->access_until && $org->access_until->isFuture(), 409);
            $existing = Invoice::where('user_id', $org->user_id)->where('snapshot->organization_request_id', $org->id)->where('status', 'open')->exists();
            if ($existing) {
                return;
            }
            $price = (int) round($org->monthly_cents * ($org->impact ? .6 : 1));
            abort_unless($price > 0, 422);
            Invoice::create(['number' => app(InvoiceService::class)->nextNumber((int) now()->year), 'user_id' => $org->user_id, 'student_id' => $org->user_id, 'enrollment_id' => null, 'period_start' => now()->toDateString(), 'period_end' => now()->addMonthNoOverflow()->toDateString(), 'subtotal_cents' => $price, 'amount_cents' => $price, 'currency' => 'EUR', 'snapshot' => ['organization_request_id' => $org->id, 'program' => ['fr' => $org->organization, 'en' => $org->organization], 'student' => $org->user->name]]);
        });

        return redirect('/billing');
    }

    public function accept(Request $r, int $member)
    {
        DB::table('academy_space_members')->where('id', $member)->where('user_id', $r->user()->id)->whereNull('accepted_at')->update(['accepted_at' => now()]);

        return back()->with('status',__('academy.save'));
    }
}
