<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendBroadcastEmails;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Region;
use App\Models\Setting;
use App\Support\RichText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request): View
    {
        $regions = Region::orderBy('sort_order')->get();
        $regionId = $request->filled('region') ? (int) $request->query('region') : null;
        $plans = Plan::with(['products.category', 'region'])
            ->when($regionId, fn ($q) => $q->where('region_id', $regionId))
            ->orderBy('region_id')->orderBy('price')->get();

        // Costs, BV, margins and the payout matrix are money-flow figures: only people with Finance
        // access get the full page. Everyone else gets a plain read-only list.
        if (! auth()->user()->canSeeFinance()) {
            return view('admin.plans.basic', compact('plans', 'regions', 'regionId'));
        }

        $costPct = (float) Setting::get('split_cost_pct', 40);

        return view('admin.plans.index', [
            'plans' => $plans,
            'regions' => $regions,
            'regionId' => $regionId,
            // The summary strip at the top. "Needs attention" = an active plan whose product cost is above its limit.
            'stats' => [
                'total' => $plans->count(),
                'active' => $plans->where('is_active', true)->count(),
                'inactive' => $plans->where('is_active', false)->count(),
                'attention' => $plans->filter(fn (Plan $p) => $p->is_active && $p->costForQty() > $p->price * $costPct / 100)->count(),
            ],
            'costPct' => (float) Setting::get('split_cost_pct', 40),
            'poolPct' => (float) Setting::get('split_pool_pct', 40),
            'companyPct' => (float) Setting::get('split_company_pct', 20),
            'selfPct' => (float) Setting::get('self_pct', 10),
            'sponsorPct' => (float) Setting::get('sponsor_pct', 20),
            'matchingPct' => (float) Setting::get('matching_pct', 10),
            'cascadeDepth' => (int) Setting::get('cascade_depth', 7),
            'levelPcts' => Setting::getLevelPercentages(),
            'rankPoolPct' => (float) Setting::get('rank_pool_pct', 3),
        ]);
    }

    /** One-click Active / Inactive switch from the plans list. An inactive plan is hidden from new purchases. */
    public function toggle(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => ! $plan->is_active]);

        return back()->with('status', $plan->is_active
            ? "{$plan->name} is active again and can be bought."
            : "{$plan->name} is switched off. Members can no longer buy it; existing orders are not affected.");
    }

    /**
     * "Clone": /plans/create?clone={id} opens this same form already filled from that plan, so every field can be
     * changed before anything is saved. Nothing is written until the form is submitted.
     */
    public function create(Request $request): View
    {
        $plan = new Plan;
        $source = null;

        if ($request->has('clone')) {
            $id = (string) $request->query('clone');
            abort_unless(ctype_digit($id), 404);
            // Region limits apply here too: staff cannot clone a plan from a region they do not have.
            $source = Plan::with('products')->findOrFail((int) $id);

            $plan->fill([
                'region_id' => $source->region_id,
                'name' => Str::limit($source->name, 248, '').' (copy)',
                'description' => $source->description,
                'price' => $source->price,
                'bv' => $source->bv,
                'is_active' => $source->is_active,
            ]);
        }

        return view('admin.plans.form', [
            'cloneFrom' => $source,
            'plan' => $plan,
            'regions' => Region::orderBy('sort_order')->get(),
            'products' => Product::orderBy('name')->get(),
            'settings' => $this->compensationSettings(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($problem = $this->sellsAtALoss($request, $data)) {
            return back()->withInput()->withErrors(['price' => $problem]);
        }

        $data['slug'] = Str::slug($data['name']);
        $plan = Plan::create($data);
        $this->syncProducts($request, $plan);

        // Tell the region's members about it, if asked (and only when it is actually on sale).
        if ($request->boolean('notify_members') && $plan->is_active) {
            SendBroadcastEmails::dispatch('plan', $plan->id);
        }

        return redirect()->route('admin.plans.index')->with('status', 'Plan created.'.$this->costNote($plan));
    }

    public function edit(Plan $plan): View
    {
        return view('admin.plans.form', [
            'plan' => $plan->load('products'),
            'regions' => Region::orderBy('sort_order')->get(),
            'products' => Product::orderBy('name')->get(),
            'settings' => $this->compensationSettings(),
        ]);
    }

    private function compensationSettings(): array
    {
        return [
            'costPct' => (float) Setting::get('split_cost_pct', 40),
            'poolPct' => (float) Setting::get('split_pool_pct', 40),
            'companyPct' => (float) Setting::get('split_company_pct', 20),
            'selfPct' => (float) Setting::get('self_pct', 10),
            'sponsorPct' => (float) Setting::get('sponsor_pct', 20),
            'matchingPct' => (float) Setting::get('matching_pct', 10),
            'rankPoolPct' => (float) Setting::get('rank_pool_pct', 3),
        ];
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $this->validated($request);

        // Orders already placed on this plan belong to its region; moving it would strand them.
        if ((int) $data['region_id'] !== (int) $plan->region_id && $plan->orders()->exists()) {
            return back()->withInput()->withErrors(['region_id' => 'This plan already has orders, so its region cannot be changed.']);
        }

        if ($problem = $this->sellsAtALoss($request, $data)) {
            return back()->withInput()->withErrors(['price' => $problem]);
        }

        $plan->update($data);
        $this->syncProducts($request, $plan);

        return redirect()->route('admin.plans.index')->with('status', 'Plan updated.'.$this->costNote($plan));
    }

    /**
     * A plan whose products cost the company more than the plan sells for loses money on every sale, before any income
     * is paid. The form shows this while typing; this is the same check on the server, so it cannot be saved by mistake.
     * Returns the message to show, or null when the plan is fine.
     */
    private function sellsAtALoss(Request $request, array $data): ?string
    {
        $qtys = collect($request->input('qty', []))->map(fn ($qty) => (int) $qty)->filter(fn (int $qty) => $qty > 0);
        $costs = Product::whereIn('id', $qtys->keys())->pluck('cost_price', 'id');
        $cost = (float) $qtys->sum(fn (int $qty, $productId) => $qty * (float) ($costs[$productId] ?? 0));
        $price = (float) $data['price'];

        if ($cost <= $price) {
            return null;
        }

        return 'The products in this plan cost ₹'.number_format($cost, 2).', which is more than the plan price of ₹'.number_format($price, 2)
            .'. Raise the price or reduce the products, so the plan is not sold at a loss.';
    }

    /** Added to the "saved" message when the products cost more than the cost share set in Settings. The plan is still saved. */
    private function costNote(Plan $plan): string
    {
        $plan->load('products');
        $costPct = (float) Setting::get('split_cost_pct', 40);
        $limit = (float) $plan->price * $costPct / 100;
        $cost = $plan->costForQty();

        if ($cost <= $limit) {
            return '';
        }

        return ' Please check it: its products cost ₹'.number_format($cost, 2).', above the '.rtrim(rtrim(number_format($costPct, 2), '0'), '.')
            .'% product cost limit for this price (₹'.number_format($limit, 2).').';
    }

    private function syncProducts(Request $request, Plan $plan): void
    {
        $qtys = $request->input('qty', []);
        $sync = [];

        foreach ($qtys as $productId => $qty) {
            if ((int) $qty > 0) {
                $sync[$productId] = ['qty' => (int) $qty];
            }
        }

        $plan->products()->sync($sync);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'region_id' => ['required', 'exists:regions,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:100000', RichText::maxText(2000)],
            'price' => ['required', 'numeric', 'min:0'],
            'bv' => ['required', 'numeric', 'min:0'],
        ], [
            'region_id.required' => 'Choose the region this plan is for.',
            'name.required' => 'Plan bundle name is required.',
            'price.required' => 'Plan price is required.',
            'price.numeric' => 'Plan price must be a valid number.',
            'price.min' => 'Plan price cannot be negative.',
            'bv.required' => 'Business Volume (BV) is required.',
            'bv.numeric' => 'Business Volume (BV) must be a valid number.',
            'bv.min' => 'Business Volume (BV) cannot be negative.',
        ]);

        $data['description'] = RichText::clean($data['description'] ?? '') ?: null;
        $data['is_active'] = $request->boolean('is_active', true);

        // A region-restricted sub-admin can only work inside the regions they were given.
        abort_unless(Region::whereKey($data['region_id'])->exists(), 403, 'You do not have access to that region.');

        return $data;
    }
}
