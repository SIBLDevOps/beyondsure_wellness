<?php

namespace App\Services;

use App\Models\Cycle;
use App\Models\LedgerEntry;
use App\Models\LockedIncome;
use App\Models\Member;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Region;
use App\Models\Scopes\AdminRegionScope;
use App\Models\Setting;
use App\Models\Withdrawal;
use App\Support\Gst;
use App\Support\ReportNames;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator as ConcreteLengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /** When set, every figure covers this one region only (its members, orders, plans and income). */
    private ?int $regionId = null;

    public function forRegion(?int $regionId): static
    {
        $this->regionId = $regionId ?: null;

        return $this;
    }

    private function inRegion(Builder $q, string $via): Builder
    {
        return $q->when($this->regionId, fn (Builder $q) => $q->whereHas($via, fn (Builder $m) => $m->where('region_id', $this->regionId)));
    }

    private function orders(): Builder
    {
        return $this->inRegion(Order::query(), 'member');
    }

    private function ledger(): Builder
    {
        return $this->inRegion(LedgerEntry::query(), 'member');
    }

    private function payments(): Builder
    {
        return $this->inRegion(Payment::query(), 'order.member');
    }

    private function withdrawals(): Builder
    {
        return $this->inRegion(Withdrawal::query(), 'member');
    }

    /**
     * Cycles are company-wide (one cycle settles every region), so their pool and payout totals include regions a
     * region-limited user cannot open. Those users get no cycle rows rather than someone else's totals.
     */
    private function cycles(): Builder
    {
        return Cycle::query()->when(AdminRegionScope::ids() !== null, fn (Builder $q) => $q->whereRaw('1 = 0'));
    }

    private function plans(): Builder
    {
        return Plan::query()->when($this->regionId, fn (Builder $q) => $q->where('region_id', $this->regionId));
    }

    /**
     * The whole team laid out by tree level, L1 to L7 and "8+": how many people sit at each depth, how
     * many are active, what they bought and what they earned in the range. Level 1 is the top of a
     * region's tree (its root); every level below is one step deeper. Covers the selected region, or
     * every region (each measured from its own root) when none is selected.
     *
     * @return array{rows: Collection, total: array}
     */
    public function networkByLevel(Carbon $from, Carbon $to, int $levels = 7): array
    {
        $members = Member::query()
            ->when($this->regionId, fn (Builder $q) => $q->where('region_id', $this->regionId))
            ->get(['id', 'path', 'status']);

        $bvByMember = $this->orders()->whereBetween('created_at', [$from, $to])->whereIn('status', ['paid', 'settled'])
            ->selectRaw('member_id, SUM(bv) as bv, SUM(COALESCE(taxable_amount, amount)) as taxable')->groupBy('member_id')->get()->keyBy('member_id');
        $incomeByMember = $this->ledger()->whereBetween('created_at', [$from, $to])->where('amount', '>', 0)
            ->selectRaw('member_id, SUM(amount) as total')->groupBy('member_id')->pluck('total', 'member_id');

        $rows = collect(range(1, $levels + 1))->mapWithKeys(fn ($l) => [$l => [
            'level' => $l, 'label' => $l > $levels ? "L{$levels}+ (deeper)" : "L{$l}", 'members' => 0, 'active' => 0, 'bv' => 0.0, 'taxable' => 0.0, 'income' => 0.0,
        ]]);

        foreach ($members as $m) {
            $depth = $m->path ? substr_count($m->path, '.') + 1 : 1;
            $key = min($depth, $levels + 1);
            $row = $rows[$key];
            $row['members']++;
            $row['active'] += $m->status === 'active' ? 1 : 0;
            $row['bv'] += (float) ($bvByMember[$m->id]->bv ?? 0);
            $row['taxable'] += (float) ($bvByMember[$m->id]->taxable ?? 0);
            $row['income'] += (float) ($incomeByMember[$m->id] ?? 0);
            $rows[$key] = $row;
        }

        // The "deeper" row only shows when somebody actually sits below level 7.
        if ($rows[$levels + 1]['members'] === 0) {
            $rows->forget($levels + 1);
        }

        return [
            'rows' => $rows->values(),
            'total' => [
                'members' => $rows->sum('members'), 'active' => $rows->sum('active'),
                'bv' => $rows->sum('bv'), 'taxable' => $rows->sum('taxable'), 'income' => $rows->sum('income'),
            ],
        ];
    }

    /**
     * One row per region for the same date range: who joined, what was sold and what was paid out.
     * Always unfiltered, so it can sit beside the region picker as the "compare regions" view.
     */
    public function regionBreakdown(Carbon $from, Carbon $to): Collection
    {
        return Region::orderBy('sort_order')->get()->map(function (Region $r) use ($from, $to) {
            $scoped = (new self)->forRegion($r->id);
            $orders = $scoped->orders()->whereBetween('created_at', [$from, $to])->whereIn('status', ['paid', 'settled'])->with('plan.products')->get();
            $revenue = (float) $orders->sum('amount');
            $taxable = round($orders->sum(fn (Order $o) => (float) ($o->taxable_amount ?? $o->amount)), 2);
            $cost = round($orders->sum(fn (Order $o) => (float) ($o->plan?->costForQty() ?? 0)), 2);
            $paidOut = (float) $scoped->ledger()->whereBetween('created_at', [$from, $to])->where('amount', '>', 0)->sum('amount');
            $profit = round($taxable - $cost - $paidOut, 2);

            return [
                'region' => $r,
                'members' => $r->members()->count(),
                'new_members' => $r->members()->whereBetween('created_at', [$from, $to])->count(),
                'orders' => $orders->count(),
                'revenue' => $revenue,
                'taxable' => $taxable,
                'cost' => $cost,
                'bv' => (float) $orders->sum('bv'),
                'paid_out' => $paidOut,
                'payout_pct' => $taxable > 0 ? round($paidOut / $taxable * 100, 1) : 0,
                'profit' => $profit,
                'margin_pct' => $taxable > 0 ? round($profit / $taxable * 100, 1) : 0,
            ];
        });
    }

    /**
     * Paginate any in-memory collection cleanly with preserved query string.
     */
    public function paginateCollection(Collection $items, int $perPage = 15, string $pageName = 'page'): LengthAwarePaginator
    {
        $page = Paginator::resolveCurrentPage($pageName);
        $total = $items->count();
        $results = $items->forPage($page, $perPage)->values();

        return (new ConcreteLengthAwarePaginator(
            $results,
            $total,
            $perPage,
            $page,
            [
                'path' => Paginator::resolveCurrentPath(),
                'pageName' => $pageName,
            ]
        ))->withQueryString();
    }

    public function range(?string $from, ?string $to): array
    {
        return [
            'from' => $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth(),
            'to' => $to ? Carbon::parse($to)->endOfDay() : now()->endOfMonth(),
        ];
    }

    /**
     * Driver-agnostic month grouping expression (supports SQLite and MySQL).
     */
    protected function dateFormatMonth(string $column = 'created_at'): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }

    public function businessOverview(Carbon $from, Carbon $to): array
    {
        $orders = $this->orders()->whereBetween('created_at', [$from, $to])->whereIn('status', ['paid', 'settled'])->with('plan.products')->get();
        $revenue = (float) $orders->sum('amount');
        $bv = (float) $orders->sum('bv');
        $paidOut = (float) $this->ledger()->whereBetween('created_at', [$from, $to])->where('amount', '>', 0)->sum('amount');
        $matchingPaid = (float) $this->ledger()->whereBetween('created_at', [$from, $to])->where('type', 'matching')->where('amount', '>', 0)->sum('amount');
        $breakerPct = (float) Setting::get('circuit_breaker_pct', 60);

        $costPct = (float) Setting::get('split_cost_pct', 40);
        $poolPct = (float) Setting::get('split_pool_pct', 40);
        $companyPct = (float) Setting::get('split_company_pct', 20);
        // Each order's GST is allocated per the actual product(s) in its plan (Settings -> 0. Tax
        // assumption sets the fallback rate; a product with its own rate overrides that), so this
        // total is the real sum, not revenue split by one blended guess.
        $gstCollected = round($orders->sum(fn (Order $o) => $o->gstAmount()), 2);
        $taxableRevenue = round($revenue - $gstCollected, 2);
        $gstPct = $taxableRevenue > 0 ? round($gstCollected / $taxableRevenue * 100, 2) : Gst::pct();

        // Profit and loss. Cost of goods is what the products inside each sold plan cost us; member
        // income is what the cycles actually paid out in the range (by type). What is left of the
        // taxable sales after both is the net profit — negative means a loss.
        $costOfGoods = round($orders->sum(fn (Order $o) => (float) ($o->plan?->costForQty() ?? 0)), 2);
        $incomeByType = $this->ledger()->whereBetween('created_at', [$from, $to])->where('amount', '>', 0)
            ->selectRaw('type, SUM(amount) as total')->groupBy('type')->pluck('total', 'type')
            ->map(fn ($v) => (float) $v);
        $grossProfit = round($taxableRevenue - $costOfGoods, 2);
        $netProfit = round($grossProfit - $paidOut, 2);

        // v2 §2B: New vs. Repurchase — reported for visibility only. Self/Sponsor/Matching pay
        // identical rates either way (CompensationEngine never checks this flag).
        $newOrders = $orders->where('is_repurchase', false);
        $repurchaseOrders = $orders->where('is_repurchase', true);
        $repurchaseRevenue = (float) $repurchaseOrders->sum('amount');
        $repurchaseRatio = $revenue > 0 ? round($repurchaseRevenue / $revenue * 100, 2) : 0;

        $monthSql = $this->dateFormatMonth('created_at');
        $trend = $this->orders()->whereIn('status', ['paid', 'settled'])
            ->whereBetween('created_at', [now()->subMonths(5)->startOfMonth(), now()->endOfMonth()])
            ->selectRaw("{$monthSql} as month, COUNT(*) as orders, SUM(amount) as revenue, SUM(bv) as bv")
            ->groupBy('month')->orderBy('month')->get();

        $previousRevenue = null;
        $trend = $trend->map(function ($row) use (&$previousRevenue) {
            $row->avg_order_value = $row->orders > 0 ? $row->revenue / $row->orders : 0;
            $row->growth_pct = $previousRevenue !== null && $previousRevenue > 0
                ? round(($row->revenue - $previousRevenue) / $previousRevenue * 100, 1)
                : null;
            $previousRevenue = (float) $row->revenue;

            return $row;
        });

        $trendAll = $trend;
        $trendPaginated = $this->paginateCollection($trendAll, 12, 'trend_page');

        return [
            'revenue' => $revenue,
            'bv' => $bv,
            'paid_out' => $paidOut,
            'payout_pct' => $revenue > 0 ? round($paidOut / $revenue * 100, 2) : 0,
            'net_margin' => $netProfit,
            'net_profit' => $netProfit,
            'gross_profit' => $grossProfit,
            'cost_of_goods' => $costOfGoods,
            'income_by_type' => $incomeByType,
            'net_margin_pct' => $taxableRevenue > 0 ? round($netProfit / $taxableRevenue * 100, 1) : 0,
            'cost_pct' => $taxableRevenue > 0 ? round($costOfGoods / $taxableRevenue * 100, 1) : 0,
            'income_pct' => $taxableRevenue > 0 ? round($paidOut / $taxableRevenue * 100, 1) : 0,
            'avg_order_value' => $orders->count() > 0 ? $revenue / $orders->count() : 0,
            'order_count' => $orders->count(),
            'target_split' => ['cost' => $costPct, 'pool' => $poolPct, 'company' => $companyPct],
            'trend' => $trendPaginated,
            'trend_all' => $trendAll,
            'gst_pct' => $gstPct,
            'gst_collected' => $gstCollected,
            'taxable_revenue' => $taxableRevenue,
            'new_business_count' => $newOrders->count(),
            'new_business_revenue' => (float) $newOrders->sum('amount'),
            'repurchase_count' => $repurchaseOrders->count(),
            'repurchase_revenue' => $repurchaseRevenue,
            'repurchase_ratio' => $repurchaseRatio,
            // v2 §10: matching actually paid ÷ new BV generated. NOTE: the circuit breaker caps
            // each individual layer-event at breaker_pct of that layer's own new BV — it does not
            // bound this network-wide aggregate. One purchase can make several ancestors newly
            // matched at once, each running its own capped cascade, so this ratio can exceed
            // breaker_pct even though no single event ever did. Confirmed empirically: a 9-deep
            // placement chain produced 70.69% here against a 50% breaker.
            'matching_paid' => $matchingPaid,
            'effective_matching_rate' => $bv > 0 ? round($matchingPaid / $bv * 100, 2) : 0,
            'breaker_pct' => $breakerPct,
        ];
    }

    public function salesAndProducts(Carbon $from, Carbon $to): array
    {
        $byPlan = $this->orders()->whereBetween('created_at', [$from, $to])
            ->whereIn('status', ['paid', 'settled'])
            ->selectRaw('plan_id, COUNT(*) as orders, SUM(amount) as revenue, SUM(bv) as bv,
                SUM(COALESCE(taxable_amount, amount)) as taxable_value,
                SUM(COALESCE(gst_amount, 0)) as gst_collected')
            ->groupBy('plan_id')->with('plan.products')->get();

        $byPlan = $byPlan->map(function ($row) {
            $unitCost = $row->plan ? $row->plan->costForQty() : 0;
            $totalCost = $unitCost * $row->orders;
            $row->cost = $totalCost;
            // Summed straight from each order's own snapshotted tax breakdown — not recomputed
            // from current product rates, so a later rate change never reshapes past revenue.
            $row->taxable_value = (float) $row->taxable_value;
            $row->gst_collected = (float) $row->gst_collected;
            $row->margin = $row->taxable_value - $totalCost;
            $row->margin_pct = $row->taxable_value > 0 ? round($row->margin / $row->taxable_value * 100, 1) : 0;
            $row->avg_order_value = $row->orders > 0 ? $row->revenue / $row->orders : 0;

            return $row;
        })->sortByDesc('revenue')->values();

        $byPlanAll = $byPlan;
        $byPlanPaginated = $this->paginateCollection($byPlanAll, 10, 'plans_page');

        $topBuyersQuery = $this->orders()->whereBetween('created_at', [$from, $to])
            ->whereIn('status', ['paid', 'settled'])
            ->selectRaw('member_id, COUNT(*) as orders, SUM(amount) as total_spent')
            ->groupBy('member_id')->orderByDesc('total_spent')->with('member');

        $topBuyers = (clone $topBuyersQuery)->paginate(15, pageName: 'buyers_page')->withQueryString();
        $topBuyersAll = (clone $topBuyersQuery)->get();

        $purchases = $this->memberPurchasesPaginated($from, $to);

        return [
            'by_plan' => $byPlanPaginated,
            'by_plan_all' => $byPlanAll,
            'purchases' => $purchases,
            'top_buyers' => $topBuyers,
            'top_buyers_all' => $topBuyersAll,
            'total_revenue' => $byPlanAll->sum('revenue'),
            'total_gst_collected' => $byPlanAll->sum('gst_collected'),
            'total_taxable_value' => $byPlanAll->sum('taxable_value'),
            'total_margin' => $byPlanAll->sum('margin'),
        ];
    }

    /** One row per settled order: which member bought which plan, and exactly which products that plan contains. */
    public function memberPurchases(Carbon $from, Carbon $to): Collection
    {
        return $this->memberPurchasesQuery($from, $to)->get()->map(fn (Order $order) => $this->mapPurchaseRow($order));
    }

    /** Same report, paginated for on-screen display — CSV export uses the unpaginated memberPurchases() above. */
    public function memberPurchasesPaginated(Carbon $from, Carbon $to, int $perPage = 50): LengthAwarePaginator
    {
        return $this->memberPurchasesQuery($from, $to)
            ->paginate($perPage, pageName: 'purchases_page')
            ->withQueryString()
            ->through(fn (Order $order) => $this->mapPurchaseRow($order));
    }

    private function memberPurchasesQuery(Carbon $from, Carbon $to): Builder
    {
        return $this->orders()->whereBetween('created_at', [$from, $to])
            ->whereIn('status', ['paid', 'settled'])
            ->with(['member', 'plan.products'])
            ->orderByDesc('created_at');
    }

    private function mapPurchaseRow(Order $order): array
    {
        return [
            'order_code' => $order->order_code,
            'date' => $order->created_at,
            'member' => $order->member,
            'plan' => $order->plan,
            'products' => $order->plan ? $order->plan->products->map(fn ($p) => "{$p->pivot->qty}x {$p->name}")->implode(', ') : '',
            'amount' => (float) $order->amount,
            'gst' => $order->gstAmount(),
            'taxable_value' => $order->netOfGst(),
            'bv' => (float) $order->bv,
            'status' => $order->status,
        ];
    }

    public function repurchaseReport(Carbon $from, Carbon $to): array
    {
        $allOrdersInRange = $this->orders()->whereBetween('created_at', [$from, $to])
            ->whereIn('status', ['paid', 'settled'])
            ->get();

        $totalRevenueAll = (float) $allOrdersInRange->sum('amount');
        $totalOrdersCount = $allOrdersInRange->count();

        // Repurchase orders in this range
        $repurchaseQuery = $this->orders()->whereBetween('created_at', [$from, $to])
            ->whereIn('status', ['paid', 'settled'])
            ->where('is_repurchase', true);

        $repurchaseOrdersAll = (clone $repurchaseQuery)->with(['member', 'plan.products'])->orderByDesc('created_at')->get();
        $repurchaseOrdersPaginated = (clone $repurchaseQuery)->with(['member', 'plan.products'])->orderByDesc('created_at')
            ->paginate(15, pageName: 'orders_page')->withQueryString()
            ->through(fn (Order $order) => $this->mapPurchaseRow($order));

        $repurchaseOrdersMappedAll = $repurchaseOrdersAll->map(fn (Order $order) => $this->mapPurchaseRow($order));

        $repurchaseCount = $repurchaseOrdersAll->count();
        $repurchaseRevenue = (float) $repurchaseOrdersAll->sum('amount');
        $repurchaseBv = (float) $repurchaseOrdersAll->sum('bv');
        $repurchaseGst = round($repurchaseOrdersAll->sum(fn (Order $o) => $o->gstAmount()), 2);
        $repurchaseTaxable = round($repurchaseRevenue - $repurchaseGst, 2);
        $repurchaseRatio = $totalRevenueAll > 0 ? round($repurchaseRevenue / $totalRevenueAll * 100, 2) : 0.0;
        $avgRepurchaseValue = $repurchaseCount > 0 ? round($repurchaseRevenue / $repurchaseCount, 2) : 0.0;

        // Top repeat buyers
        $buyersGrouped = $repurchaseOrdersAll->groupBy('member_id')->map(function (Collection $orders, $memberId) {
            $member = $orders->first()?->member;
            $firstOrder = $this->orders()->where('member_id', $memberId)->whereIn('status', ['paid', 'settled'])->oldest('created_at')->first();

            return (object) [
                'member' => $member,
                'repurchase_orders' => $orders->count(),
                'total_spent' => (float) $orders->sum('amount'),
                'total_bv' => (float) $orders->sum('bv'),
                'first_order_date' => $firstOrder?->created_at,
                'latest_order_date' => $orders->max('created_at'),
            ];
        })->sortByDesc('total_spent')->values();

        $buyersPaginated = $this->paginateCollection($buyersGrouped, 15, 'buyers_page');

        // Repurchase by plan
        $byPlanGrouped = $repurchaseOrdersAll->groupBy('plan_id')->map(function (Collection $orders) use ($repurchaseRevenue) {
            $plan = $orders->first()?->plan;
            $rev = (float) $orders->sum('amount');

            return (object) [
                'plan' => $plan,
                'orders' => $orders->count(),
                'revenue' => $rev,
                'bv' => (float) $orders->sum('bv'),
                'avg_value' => $orders->count() > 0 ? round($rev / $orders->count(), 2) : 0.0,
                'share_pct' => $repurchaseRevenue > 0 ? round($rev / $repurchaseRevenue * 100, 1) : 0.0,
            ];
        })->sortByDesc('revenue')->values();

        $byPlanPaginated = $this->paginateCollection($byPlanGrouped, 10, 'plans_page');

        return [
            'total_revenue_all' => $totalRevenueAll,
            'total_orders_count' => $totalOrdersCount,
            'repurchase_count' => $repurchaseCount,
            'repurchase_revenue' => $repurchaseRevenue,
            'repurchase_taxable' => $repurchaseTaxable,
            'repurchase_gst' => $repurchaseGst,
            'repurchase_bv' => $repurchaseBv,
            'repurchase_ratio' => $repurchaseRatio,
            'avg_repurchase_value' => $avgRepurchaseValue,
            'unique_repeat_buyers' => $buyersGrouped->count(),
            'orders' => $repurchaseOrdersPaginated,
            'orders_all' => $repurchaseOrdersMappedAll,
            'top_buyers' => $buyersPaginated,
            'top_buyers_all' => $buyersGrouped,
            'by_plan' => $byPlanPaginated,
            'by_plan_all' => $byPlanGrouped,
        ];
    }

    public function payouts(Carbon $from, Carbon $to): array
    {
        $cyclesQuery = $this->cycles()->whereBetween('period_end', [$from, $to])->orderByDesc('period_end');
        $cycles = (clone $cyclesQuery)->paginate(10, pageName: 'cycles_page')->withQueryString();
        $cyclesAll = (clone $cyclesQuery)->get();

        $byType = $this->ledger()->whereBetween('created_at', [$from, $to])
            ->where('amount', '>', 0)
            ->selectRaw('type, SUM(amount) as total, COUNT(*) as entries')
            ->groupBy('type')->get();

        $earningsByMemberQuery = $this->ledger()->whereBetween('created_at', [$from, $to])
            ->where('amount', '>', 0)
            ->selectRaw('member_id, SUM(amount) as total')
            ->groupBy('member_id')->orderByDesc('total');

        $allEarnings = (clone $earningsByMemberQuery)->get();
        $topEarners = (clone $earningsByMemberQuery)->with('member')->paginate(15, pageName: 'earners_page')->withQueryString();
        $topEarnersAll = (clone $earningsByMemberQuery)->with('member')->get();

        $totalEarned = $allEarnings->sum('total');
        $top10Count = max(1, (int) ceil($allEarnings->count() * 0.1));
        $top10Concentration = $totalEarned > 0
            ? round($allEarnings->take($top10Count)->sum('total') / $totalEarned * 100, 2)
            : 0;

        $walletLiability = (float) $this->ledger()->sum('amount');

        // Sponsor income nobody earned because the sponsor was not active that day: the company keeps it.
        $keptSponsor = LockedIncome::ready()
            ? (float) $this->inRegion(LockedIncome::query(), 'member')->where('type', 'sponsor')->whereBetween('created_at', [$from, $to])->sum('amount')
            : 0.0;

        return [
            'kept_sponsor' => $keptSponsor,
            'cycles' => $cycles,
            'cycles_all' => $cyclesAll,
            'by_type' => $byType,
            'top_earners' => $topEarners,
            'top_earners_all' => $topEarnersAll,
            'top10_concentration' => $top10Concentration,
            'wallet_liability' => $walletLiability,
        ];
    }

    public function pendingAndCash(): array
    {
        $pendingPaymentsQuery = $this->payments()->where('status', 'pending')->with('order.member')->latest();
        $allPendingPayments = (clone $pendingPaymentsQuery)->get();
        $pendingPayments = (clone $pendingPaymentsQuery)->paginate(15, pageName: 'payments_page')->withQueryString();

        $agingBuckets = $allPendingPayments->groupBy(function (Payment $p) {
            $days = $p->created_at->diffInDays(now());

            return match (true) {
                $days <= 2 => '0-2 days',
                $days <= 7 => '3-7 days',
                default => '8+ days',
            };
        })->map->count();

        $withdrawalsQuery = $this->withdrawals()->where('status', 'approved')
            ->whereDoesntHave('batches', fn ($q) => $q->where('status', 'draft'))
            ->with('member')->latest();
        $withdrawalsAwaitingDispatchAll = (clone $withdrawalsQuery)->get();
        $withdrawalsAwaitingDispatch = (clone $withdrawalsQuery)->paginate(15, pageName: 'withdrawals_page')->withQueryString();

        $unsettledOrdersQuery = $this->orders()->where('status', 'paid')->whereNull('cycle_id')->with('member', 'plan')->latest();
        $unsettledOrdersAll = (clone $unsettledOrdersQuery)->get();
        $unsettledOrders = (clone $unsettledOrdersQuery)->paginate(15, pageName: 'unsettled_page')->withQueryString();

        return [
            'pending_payments' => $pendingPayments,
            'pending_payments_all' => $allPendingPayments,
            'aging_buckets' => $agingBuckets,
            'withdrawals_awaiting_dispatch' => $withdrawalsAwaitingDispatch,
            'withdrawals_awaiting_dispatch_all' => $withdrawalsAwaitingDispatchAll,
            'unsettled_orders' => $unsettledOrders,
            'unsettled_orders_all' => $unsettledOrdersAll,
        ];
    }

    public function complianceSummary(Carbon $from, Carbon $to): array
    {
        $monthSql = $this->dateFormatMonth('created_at');
        $byMonth = $this->ledger()->whereBetween('created_at', [$from, $to])
            ->selectRaw("{$monthSql} as month, SUM(CASE WHEN amount > 0 THEN amount ELSE 0 END) as distributed, SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END) as withdrawn")
            ->groupBy('month')->orderBy('month')->get();

        $byMonthPaginated = $this->paginateCollection($byMonth, 12, 'months_page');

        $overpaidQuery = $this->cycles()->whereColumn('total_paid', '>', 'pool_bv')->latest('period_end');
        $overpaidCycles = (clone $overpaidQuery)->paginate(10, pageName: 'overpaid_page')->withQueryString();
        $overpaidCyclesAll = (clone $overpaidQuery)->get();

        $costCapBreachesAll = $this->plans()->with('products')->get()->filter(function (Plan $plan) {
            $costPct = (float) Setting::get('split_cost_pct', 40);
            $costTarget = (float) $plan->price * $costPct / 100;

            return $plan->is_active && $plan->costForQty() > $costTarget;
        })->values();

        $costCapBreaches = $this->paginateCollection($costCapBreachesAll, 10, 'cost_cap_page');

        return [
            'by_month' => $byMonthPaginated,
            'by_month_all' => $byMonth,
            'overpaid_cycles' => $overpaidCycles,
            'overpaid_cycles_all' => $overpaidCyclesAll,
            'cost_cap_breaches' => $costCapBreaches,
            'cost_cap_breaches_all' => $costCapBreachesAll,
        ];
    }

    // ------------------------------------------------------------------------------------------ money distribution

    /**
     * Where the money of the approved cycles in a period went, reconciled to the orders and the ledger: sales, GST,
     * the BV pool that funds income, what was paid to members by type, and what the company kept (income nobody could
     * receive because the member was not active, and the pool that no match used). One row per cycle, plus totals.
     */
    public function moneyFlow(Carbon $from, Carbon $to): array
    {
        $cycles = Cycle::where('status', 'approved')->whereBetween('approved_at', [$from, $to])->orderByDesc('id')->get();
        $ids = $cycles->pluck('id');

        $orders = $ids->isEmpty() ? collect() : $this->orders()->whereIn('cycle_id', $ids)
            ->selectRaw('cycle_id, count(*) as n, sum(amount) as amount, sum(gst_amount) as gst, sum(taxable_amount) as taxable, sum(bv) as bv')
            ->groupBy('cycle_id')->get()->keyBy('cycle_id');

        $ledger = $ids->isEmpty() ? collect() : $this->ledger()->whereIn('cycle_id', $ids)->whereIn('type', ['self', 'sponsor', 'matching', 'rank'])
            ->selectRaw('cycle_id, type, sum(amount) as s')->groupBy('cycle_id', 'type')->get()->groupBy('cycle_id');

        $locked = ($ids->isEmpty() || ! LockedIncome::ready()) ? collect() : $this->inRegion(LockedIncome::query(), 'member')
            ->whereIn('cycle_id', $ids)->selectRaw('cycle_id, type, sum(amount) as s')->groupBy('cycle_id', 'type')->get()->groupBy('cycle_id');

        $sum = fn ($rows, string $type) => (float) ($rows?->firstWhere('type', $type)?->s ?? 0);
        $rows = [];

        foreach ($cycles as $c) {
            $o = $orders->get($c->id);
            $l = $ledger->get($c->id);
            $k = $locked->get($c->id);
            $pool = (float) ($o->bv ?? 0);
            $paid = $sum($l, 'self') + $sum($l, 'sponsor') + $sum($l, 'matching') + $sum($l, 'rank');
            $unspent = $pool - $paid;
            $missedS = $sum($k, 'sponsor');
            $missedM = $sum($k, 'matching');

            $rows[] = [
                'cycle' => $c,
                'orders' => (int) ($o->n ?? 0),
                'sales' => (float) ($o->amount ?? 0),
                'gst' => (float) ($o->gst ?? 0),
                'taxable' => (float) ($o->taxable ?? 0),
                'pool_bv' => $pool,
                'self' => $sum($l, 'self'),
                'sponsor' => $sum($l, 'sponsor'),
                'matching' => $sum($l, 'matching'),
                'rank' => $sum($l, 'rank'),
                'paid' => $paid,
                'paid_pct' => $pool > 0 ? round($paid / $pool * 100, 1) : 0.0,
                'unspent' => $unspent,
                'missed_sponsor' => $missedS,
                'missed_matching' => $missedM,
                'not_generated' => max(0.0, $unspent - $missedS - $missedM),
            ];
        }

        $keys = ['orders', 'sales', 'gst', 'taxable', 'pool_bv', 'self', 'sponsor', 'matching', 'rank', 'paid', 'unspent', 'missed_sponsor', 'missed_matching', 'not_generated'];
        $totals = [];
        foreach ($keys as $key) {
            $totals[$key] = array_sum(array_column($rows, $key));
        }
        $totals['orders'] = (int) $totals['orders'];
        $totals['paid_pct'] = $totals['pool_bv'] > 0 ? round($totals['paid'] / $totals['pool_bv'] * 100, 1) : 0.0;

        return ['cycles' => $rows, 'totals' => $totals];
    }

    /** One order and every rupee it produced: the income lines posted for it, and the sponsor income nobody could receive. */
    public function orderTrace(string $code): ?array
    {
        $order = $this->orders()->where('order_code', $code)->with('member', 'plan')->first();

        if (! $order) {
            return null;
        }

        return [
            'order' => $order,
            'lines' => $this->ledger()->where('order_id', $order->id)->with('member')->orderBy('id')->get(),
            'kept' => LockedIncome::ready() ? LockedIncome::where('order_id', $order->id)->with('member')->orderBy('id')->get() : collect(),
        ];
    }
    // ------------------------------------------------------------------------------------------ 7th level cascade

    public const CASCADE_SLOTS = 7;

    /** Matching income that names the event it came from, in the period (and region, when one is chosen). */
    private function cascadeEntries(Carbon $from, Carbon $to): Builder
    {
        return $this->ledger()->where('type', 'matching')->whereNotNull('source_member_id')->whereBetween('created_at', [$from, $to]);
    }

    /** The level a matching line was paid at, from its description ("Level 3" / "level 7"); null when it names none. */
    private function cascadeLevel(string $description): ?int
    {
        return preg_match('/level (\d+)/i', $description, $m) ? (int) $m[1] : null;
    }

    private function cascadeIsRoot(string $description): bool
    {
        return str_starts_with($description, 'Root matching');
    }

    /** One row per level (1 to 7): rate, payments, amount paid, and how much of it was the root's slot. Adds up to the ledger. */
    public function cascadeSummary(Carbon $from, Carbon $to): array
    {
        $rates = Setting::getLevelPercentages();
        $levels = [];
        for ($i = 1; $i <= self::CASCADE_SLOTS; $i++) {
            $levels[$i] = ['level' => $i, 'rate' => (float) ($rates[$i] ?? 0), 'payments' => 0, 'paid' => 0.0, 'root_payments' => 0, 'root_paid' => 0.0];
        }
        $beyond = ['payments' => 0, 'paid' => 0.0];
        $rootPaid = 0.0;
        $total = 0.0;

        foreach ($this->cascadeEntries($from, $to)->select(['amount', 'description'])->cursor() as $e) {
            $amount = (float) $e->amount;
            $level = $this->cascadeLevel((string) $e->description);
            $total += $amount;

            if ($level === null || $level < 1 || $level > self::CASCADE_SLOTS) {
                $beyond['payments']++;
                $beyond['paid'] += $amount;

                continue;
            }
            $levels[$level]['payments']++;
            $levels[$level]['paid'] += $amount;
            if ($this->cascadeIsRoot((string) $e->description)) {
                $levels[$level]['root_payments']++;
                $levels[$level]['root_paid'] += $amount;
                $rootPaid += $amount;
            }
        }

        $events = DB::query()->fromSub($this->cascadeEntries($from, $to)->select('cycle_id', 'source_member_id')->groupBy('cycle_id', 'source_member_id'), 'pairs')->count();

        return [
            'levels' => array_map(fn ($l) => $l + ['share' => $total > 0 ? round($l['paid'] / $total * 100, 1) : 0.0], $levels),
            'total' => round($total, 2),
            'root_paid' => round($rootPaid, 2),
            'beyond' => $beyond,
            'events' => $events,
        ];
    }

    /**
     * The events (a match at one member in one cycle), newest first, each with its seven slots: the member paid,
     * the amount, and whether it was the root's slot. An unused slot is null.
     */
    public function cascadeEvents(Carbon $from, Carbon $to, ?int $perPage = 25): LengthAwarePaginator|Collection
    {
        $pairs = $this->cascadeEntries($from, $to)
            ->select('cycle_id', 'source_member_id', DB::raw('max(id) as last_id'))
            ->groupBy('cycle_id', 'source_member_id')
            ->orderByDesc('last_id');
        $pairs = $perPage ? $pairs->paginate($perPage)->withQueryString() : $pairs->get();
        $items = $pairs instanceof LengthAwarePaginator ? collect($pairs->items()) : $pairs;

        if ($items->isEmpty()) {
            return $pairs;
        }

        $entries = $this->cascadeEntries($from, $to)
            ->whereIn('source_member_id', $items->pluck('source_member_id')->unique())
            ->with(['member:id,name,member_code,phone,region_id', 'sourceMember:id,name,member_code,region_id', 'cycle:id,period_start,period_end'])
            ->orderBy('id')->get()
            ->groupBy(fn ($e) => ($e->cycle_id ?? 0).'-'.$e->source_member_id);

        $events = $items->map(function ($pair) use ($entries) {
            $group = $entries->get(($pair->cycle_id ?? 0).'-'.$pair->source_member_id, collect());
            $slots = array_fill(1, self::CASCADE_SLOTS, null);
            $total = 0.0;
            foreach ($group as $e) {
                $level = $this->cascadeLevel((string) $e->description);
                $total += (float) $e->amount;
                if ($level === null || $level < 1 || $level > self::CASCADE_SLOTS) {
                    continue;
                }
                $slots[$level] = [
                    'member' => $e->member,
                    'amount' => (float) ($slots[$level]['amount'] ?? 0) + (float) $e->amount,
                    'root' => $this->cascadeIsRoot((string) $e->description),
                ];
            }

            return [
                'source' => $group->first()?->sourceMember,
                'cycle' => $group->first()?->cycle,
                'date' => $group->last()?->created_at,
                'slots' => $slots,
                'total' => round($total, 2),
            ];
        })->filter(fn ($e) => $e['source'] !== null)->values();

        return $pairs instanceof LengthAwarePaginator ? $pairs->setCollection($events) : $events;
    }

    public function levelIncomeDistribution(Carbon $from, Carbon $to): array
    {
        $levelPcts = Setting::getLevelPercentages();
        $cascadeDepth = count($levelPcts);
        $selfPct = (float) Setting::get('self_pct', 10);
        $sponsorPct = (float) Setting::get('sponsor_pct', 20);
        $matchingPct = (float) Setting::get('matching_pct', 10);
        $rankPoolPct = (float) Setting::get('rank_pool_pct', 3);
        $splitCostPct = (float) Setting::get('split_cost_pct', 40);
        $splitPoolPct = (float) Setting::get('split_pool_pct', 40);
        $splitCompanyPct = (float) Setting::get('split_company_pct', 20);
        $monthlyCap = (float) Setting::get('match_cap_per_cycle', 600000);
        $weeklyCap = (float) Setting::get('match_cap_per_week', 150000);
        $breakerPct = (float) Setting::get('circuit_breaker_pct', 60);
        $totalBv = (float) $this->orders()->whereBetween('created_at', [$from, $to])->whereIn('status', ['paid', 'settled'])->sum('bv');

        // Simulation for active plans
        $plans = $this->plans()->where('is_active', true)->orderBy('price')->get()->map(function (Plan $plan) use ($levelPcts, $selfPct, $sponsorPct) {
            $selfAmt = round($plan->bv * ($selfPct / 100), 2);
            $sponsorAmt = round($plan->bv * ($sponsorPct / 100), 2);

            $levelAmounts = [];
            $totalCascade = 0.0;
            foreach ($levelPcts as $lvl => $pct) {
                $amt = round($plan->bv * ($pct / 100), 2);
                $levelAmounts[$lvl] = $amt;
                $totalCascade += $amt;
            }
            $maxPayout = round($selfAmt + $sponsorAmt + $totalCascade, 2);

            return [
                'plan' => $plan,
                'self_amount' => $selfAmt,
                'sponsor_amount' => $sponsorAmt,
                'matching_per_level' => $levelAmounts[1] ?? 0,
                'level_amounts' => $levelAmounts,
                'total_cascade' => $totalCascade,
                'max_payout' => $maxPayout,
                'payout_pct' => $plan->bv > 0 ? round(($maxPayout / $plan->bv) * 100, 1) : 0,
            ];
        });

        // Actual distributed entries in date range
        $allEntries = $this->ledger()->whereBetween('created_at', [$from, $to])
            ->where('amount', '>', 0)
            ->with(['member', 'sourceMember'])
            ->get();

        $selfEntries = $allEntries->where('type', 'self');
        $sponsorEntries = $allEntries->where('type', 'sponsor');
        $matchingEntries = $allEntries->where('type', 'matching');
        $rankEntries = $allEntries->where('type', 'rank');

        $totalSelf = (float) $selfEntries->sum('amount');
        $totalSponsor = (float) $sponsorEntries->sum('amount');
        $totalMatching = (float) $matchingEntries->sum('amount');
        $totalRank = (float) $rankEntries->sum('amount');
        $totalDistributed = $totalSelf + $totalSponsor + $totalMatching + $totalRank;

        // Map matching entries to their cascade level. The engine (CompensationEngine::payMatching)
        // writes the exact level into every entry's description as "Matching cascade (Level N) from
        // {code}" — read that back directly instead of re-deriving it by walking the placement tree,
        // which previously undercounted every level by one (it started counting one step too late).
        $matchingByLevel = [];
        foreach (array_keys($levelPcts) as $lvl) {
            $matchingByLevel[$lvl] = [
                'amount' => 0.0,
                'entries' => 0,
                'earners' => [],
            ];
        }

        foreach ($matchingEntries as $entry) {
            $earnerId = $entry->member_id;

            // A root's last-slot payout is written "Root matching (level N, ...)", with a small "l".
            $level = $this->cascadeLevel((string) $entry->description) ?? 1;

            if (! isset($matchingByLevel[$level])) {
                $matchingByLevel[$level] = [
                    'amount' => 0.0,
                    'entries' => 0,
                    'earners' => [],
                ];
            }

            $matchingByLevel[$level]['amount'] += (float) $entry->amount;
            $matchingByLevel[$level]['entries']++;
            $matchingByLevel[$level]['earners'][$earnerId] = true;
        }

        // Level-by-level summary rows. Walk every level that is either currently configured OR
        // has real historical ledger entries (e.g. a level paid out under a cascade depth that
        // was later shortened) — showing only the configured range would silently drop real,
        // already-paid money from the table.
        $allLevelNumbers = collect(array_keys($levelPcts))
            ->merge(array_keys($matchingByLevel))
            ->unique()
            ->sort()
            ->values();

        $levelRows = [];
        foreach ($allLevelNumbers as $lvl) {
            $pct = $levelPcts[$lvl] ?? 0;
            $matchData = $matchingByLevel[$lvl] ?? ['amount' => 0.0, 'entries' => 0, 'earners' => []];
            $matchAmt = (float) $matchData['amount'];
            $sponAmt = ($lvl === 1) ? $totalSponsor : 0.0;
            $lvlTotal = $matchAmt + $sponAmt;
            $uniqueEarnersCount = ($lvl === 1)
                ? count(array_unique(array_merge(array_keys($matchData['earners'] ?? []), $sponsorEntries->pluck('member_id')->all())))
                : count($matchData['earners'] ?? []);
            $isActiveDepth = isset($levelPcts[$lvl]);

            $levelRows[] = [
                'level' => $lvl,
                'label' => $lvl === 1 ? 'Level 1 (Direct Referral & 1st Match)' : "Level {$lvl} (Generation {$lvl})",
                'matching_rate' => $pct,
                'sponsor_rate' => ($lvl === 1) ? $sponsorPct : 0,
                'sponsor_paid' => $sponAmt,
                'matching_paid' => $matchAmt,
                'total_paid' => $lvlTotal,
                'entries_count' => ($lvl === 1 ? $sponsorEntries->count() : 0) + ($matchData['entries'] ?? 0),
                'unique_earners' => $uniqueEarnersCount,
                'share_pct' => $totalDistributed > 0 ? round(($lvlTotal / $totalDistributed) * 100, 1) : 0,
                'is_active_depth' => $isActiveDepth,
            ];
        }

        return [
            'rates' => [
                'cascade_depth' => $cascadeDepth,
                'self_pct' => $selfPct,
                'sponsor_pct' => $sponsorPct,
                'matching_pct' => $matchingPct,
                'level_pcts' => $levelPcts,
                'total_level_pct' => array_sum($levelPcts),
                'rank_pool_pct' => $rankPoolPct,
                'split_cost_pct' => $splitCostPct,
                'split_pool_pct' => $splitPoolPct,
                'split_company_pct' => $splitCompanyPct,
                'monthly_cap' => $monthlyCap,
                'weekly_cap' => $weeklyCap,
                'breaker_pct' => $breakerPct,
                'max_cascade_pct' => array_sum($levelPcts),
                'total_compensation_pct' => round($selfPct + $sponsorPct + array_sum($levelPcts) + $rankPoolPct, 2),
            ],
            'plans' => $plans,
            'summary' => [
                'total_distributed' => $totalDistributed,
                'total_level_income' => $totalSponsor + $totalMatching,
                'total_sponsor' => $totalSponsor,
                'total_matching' => $totalMatching,
                'total_self' => $totalSelf,
                'total_rank' => $totalRank,
                // v2 §10: matching paid ÷ new BV generated. The breaker caps each layer-event,
                // not this network-wide ratio — see the longer note in businessOverview() above.
                'effective_matching_rate' => $totalBv > 0 ? round($totalMatching / $totalBv * 100, 2) : 0,
            ],
            'level_rows' => collect($levelRows),
        ];
    }

    /**
     * The same money as levelIncomeDistribution(), viewed per member instead of per level —
     * every member who earned anything in range, with their full Self/Sponsor/Matching/Rank
     * split and how deep they sit in the placement tree. Depth is counted from the member
     * themself, not from the admin/root: a member's own cascade always reaches the same number
     * of upline generations regardless of how many generations exist above them to the root —
     * depth here is shown for context only, it does not gate eligibility.
     */
    public function memberIncomeBreakdownPaginated(Carbon $from, Carbon $to, int $perPage = 50): LengthAwarePaginator
    {
        return $this->memberIncomeBreakdownQuery($from, $to)
            ->paginate($perPage, pageName: 'earners_page')
            ->withQueryString()
            ->through(fn (LedgerEntry $row) => $this->mapMemberIncomeRow($row));
    }

    /** Unpaginated — every earner in range, for CSV export. */
    public function memberIncomeBreakdown(Carbon $from, Carbon $to): Collection
    {
        return $this->memberIncomeBreakdownQuery($from, $to)->get()->map(fn (LedgerEntry $row) => $this->mapMemberIncomeRow($row));
    }

    private function memberIncomeBreakdownQuery(Carbon $from, Carbon $to): Builder
    {
        return $this->ledger()->whereBetween('created_at', [$from, $to])
            ->where('amount', '>', 0)
            ->selectRaw('member_id,
                SUM(CASE WHEN type = "self" THEN amount ELSE 0 END) as self_income,
                SUM(CASE WHEN type = "sponsor" THEN amount ELSE 0 END) as sponsor_income,
                SUM(CASE WHEN type = "matching" THEN amount ELSE 0 END) as matching_income,
                SUM(CASE WHEN type = "rank" THEN amount ELSE 0 END) as rank_income,
                SUM(amount) as total_income,
                COUNT(*) as entries')
            ->groupBy('member_id')
            ->orderByDesc('total_income')
            ->with('member');
    }

    private function mapMemberIncomeRow(LedgerEntry $row): array
    {
        $member = $row->member;
        $depth = $member && $member->path ? substr_count(trim($member->path, '.'), '.') + 1 : 0;

        return [
            'member' => $member,
            'depth' => $depth,
            'self_income' => (float) $row->self_income,
            'sponsor_income' => (float) $row->sponsor_income,
            'matching_income' => (float) $row->matching_income,
            'rank_income' => (float) $row->rank_income,
            'total_income' => (float) $row->total_income,
            'entries' => (int) $row->entries,
        ];
    }

    /**
     * Spreadsheet programs run a cell that starts with = + - @ (or a tab / carriage return) as a formula. Text written by
     * members (names, references) ends up in these files, so such text is defused with a leading apostrophe.
     * Real numbers, and strings that are plain numbers such as "-12.00", are left exactly as they are.
     */
    private function csvCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /** Named after the report that is being downloaded: class, report, region and date (or month). */
    private function downloadName(): string
    {
        $route = request()->route()?->getName();
        $period = $route === 'admin.reports.gst.csv' ? GstReportService::month(request()->query('month'))->format('Y-m') : null;

        return ReportNames::fileName($route, $this->regionId, $period);
    }

    public function csv(Collection|array $rows, array $headers): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows, $headers) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_map([$this, 'csvCell'], $headers));

            foreach ($rows as $row) {
                fputcsv($out, array_map([$this, 'csvCell'], is_array($row) ? $row : (array) $row));
            }

            fclose($out);
        }, $this->downloadName(), ['Content-Type' => 'text/csv']);
    }
}
