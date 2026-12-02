<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Plan;
use App\Models\Program;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Plans carry the price. Prices are the client's decision, so they are always entered here, never seeded. */
class PlanController extends Controller
{
    public function store(Request $request, Program $program): RedirectResponse
    {
        $plan = $program->plans()->create($this->data($request));
        activity('plans')->causedBy($request->user())->performedOn($plan)->event('plan.created')->log('plan.created');

        return back()->with('status', 'saved');
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->data($request));
        activity('plans')->causedBy($request->user())->performedOn($plan)
            ->withProperties(['price_cents' => $plan->price_cents])->event('plan.updated')->log('plan.updated');

        return back()->with('status', 'saved');
    }

    /** Attaches a plan to a circle. Invoices are created from the circle's plan. */
    public function assign(Request $request, Cohort $cohort): RedirectResponse
    {
        $data = $request->validate(['plan_id' => ['nullable', 'integer']]);
        $planId = $data['plan_id'] ?? null;
        abort_if($planId !== null && ! Plan::where('id', $planId)->where('program_id', $cohort->program_id)->exists(), 422);

        $cohort->update(['plan_id' => $planId]);

        return back()->with('status', 'saved');
    }

    private function data(Request $request): array
    {
        $data = $request->validate([
            'name.ar' => ['required', 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'name.fr' => ['nullable', 'string', 'max:120'],
            // Entered in euros; an empty price keeps the plan unsellable.
            'price' => ['nullable', 'numeric', 'min:0', 'max:5000'],
            'sessions_per_month' => ['required', 'integer', 'between:1,31'],
            'group_size' => ['required', 'integer', 'between:1,30'],
            'active' => ['boolean'],
        ]);

        return [
            'name' => array_filter($data['name'], fn ($v) => filled($v)),
            'price_cents' => isset($data['price']) ? (int) round($data['price'] * 100) : null,
            'sessions_per_month' => $data['sessions_per_month'],
            'group_size' => $data['group_size'],
            'active' => $data['active'] ?? true,
        ];
    }
}
