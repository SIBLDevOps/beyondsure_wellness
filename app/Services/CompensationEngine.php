<?php

namespace App\Services;

use App\Models\Cycle;
use App\Models\LedgerEntry;
use App\Models\LockedIncome;
use App\Models\Member;
use App\Models\MemberLegTotal;
use App\Models\MemberWeeklyTotal;
use App\Models\Order;
use App\Models\Rank;
use App\Models\Setting;
use App\Support\BusinessDay;
use App\Support\CompensationSettings;
use Illuminate\Support\Facades\DB;

class CompensationEngine
{
    private float $selfPct;

    private float $sponsorPct;

    private float $matchingPct;

    private int $cascadeDepth;

    /** @var array<int, float> */
    private array $levelPcts;

    private float $rankPoolPct;

    private float $monthlyCap;

    private float $weeklyCap;

    private float $breakerPct;

    /**
     * v2 model §4 (Eligibility): minimum new BV a layer must generate in a cycle before matching
     * applies at all, keyed by layer depth (member's own generation from the root) with a
     * 'fallback' for anything deeper than configured. Empty/zero = gate off. Self and Sponsor
     * are never gated — only matching.
     *
     * @var array<int|string, float>
     */
    private array $eligibilityMinVolumes;

    /**
     * New (non-carry-forward) BV credited to each node's legs during the current run(),
     * keyed by member_id => ['left' => float, 'right' => float]. Powers the v2 circuit
     * breaker, which is measured against a layer's *new* BV, not its matched BV.
     *
     * @var array<int, array{left: float, right: float}>
     */
    private array $newBvThisRun = [];

    public function __construct()
    {
        $this->selfPct = (float) Setting::get('self_pct', 10) / 100;
        $this->sponsorPct = (float) Setting::get('sponsor_pct', 20) / 100;
        $this->matchingPct = (float) Setting::get('matching_pct', 10) / 100;
        $this->cascadeDepth = (int) Setting::get('cascade_depth', 7);
        $this->levelPcts = Setting::getLevelPercentages();
        $this->rankPoolPct = (float) Setting::get('rank_pool_pct', 3) / 100;
        $this->monthlyCap = (float) Setting::get('match_cap_per_cycle', 600000);
        $this->weeklyCap = (float) Setting::get('match_cap_per_week', 150000);
        $this->breakerPct = (float) Setting::get('circuit_breaker_pct', 60) / 100;
        $this->eligibilityMinVolumes = Setting::getEligibilityMinVolumes();
        // Who has not paid yet earns sponsor and matching income only if the admin switched that on.
        $this->inactiveEarnsSponsor = CompensationSettings::inactiveEarnsSponsor();
        $this->inactiveEarnsMatching = CompensationSettings::inactiveEarnsMatching();
    }

    private bool $inactiveEarnsSponsor = false;

    private bool $inactiveEarnsMatching = false;

    /** Someone who has never paid has status "inactive". Their share is simply not paid: the company keeps it. */
    private function mayEarn(?Member $member, bool $inactiveAllowed): bool
    {
        return $member !== null && ($member->status === 'active' || $inactiveAllowed);
    }

    /**
     * Settle every paid, unassigned order into $cycle: post Self, Sponsor and Matching
     * income to the ledger, update leg totals, then pay the Rank pool from whatever
     * budget is left. R9: matching payouts are capped both per calendar month and per
     * ISO week (Phase 2 §3.4 option 2 — tracked independently of cycle length).
     */
    public function run(Cycle $cycle): void
    {
        DB::transaction(function () use ($cycle) {
            $this->newBvThisRun = [];
            $orders = Order::where('status', 'paid')->whereNull('cycle_id')->lockForUpdate()->with('member.sponsor', 'payment')->get();

            $poolBv = 0.0;
            $totalPaid = 0.0;

            foreach ($orders as $order) {
                $order->update(['status' => 'settled', 'cycle_id' => $cycle->id]);
                $poolBv += (float) $order->bv;
                $totalPaid += $this->postSelfAndSponsor($order, $cycle);          // only what was not already paid at approval
                $totalPaid += $this->takeIntoCycle($order, $cycle);               // what was paid at approval now belongs to this cycle
                $this->creditLegTotals($order);
            }

            $totalPaid += $this->runMatching($cycle, $poolBv, $totalPaid);
            $totalPaid += $this->runRankPool($cycle, $poolBv, $totalPaid);

            $cycle->update([
                'status' => 'approved',
                'pool_bv' => $poolBv,
                'total_paid' => $totalPaid,
                'approved_at' => now(),
            ]);
        });
    }

    /**
     * Pays the buyer's self income and the sponsor's sponsor income for an approved order, at once (no cycle needed).
     * Safe to call again: a line that was already paid, or already recorded as lost, is never posted a second time.
     * Matching income is not part of this; it waits for the billing cycle. Returns the amount posted now.
     */
    public function postOrderIncome(Order $order): float
    {
        $order->loadMissing('member.sponsor', 'payment');

        return $this->postSelfAndSponsor($order, null);
    }

    /**
     * After a member has just become active: sponsor income that was lost only because they were not active yet when a
     * direct of theirs was approved is given to them, if their activation day is on or before that purchase's day
     * (the same-day-until-23:59 rule). Only income not yet settled into a cycle is released.
     */
    public function releaseSponsorIncomeFor(Member $sponsor): float
    {
        if (! LockedIncome::ready()) {
            return 0.0;
        }

        $released = 0.0;
        $rows = LockedIncome::where('member_id', $sponsor->id)->where('type', 'sponsor')->whereNotNull('order_id')->whereNull('cycle_id')->get();

        foreach ($rows as $row) {
            $order = Order::withoutGlobalScopes()->with('payment', 'member')->find($row->order_id);

            if (! $order || ! $this->sponsorQualifies($sponsor->fresh(), $order)) {
                continue;
            }

            if (! LedgerEntry::where('order_id', $order->id)->where('type', 'sponsor')->exists()) {
                LedgerEntry::create([
                    'member_id' => $sponsor->id,
                    'source_member_id' => $order->member_id,
                    'order_id' => $order->id,
                    'cycle_id' => null,
                    'type' => 'sponsor',
                    'amount' => $row->amount,
                    'description' => "Sponsor income on order {$order->order_code}",
                ]);
                $released += (float) $row->amount;
            }
            $row->delete();
        }

        return $released;
    }

    /** What was paid at approval (still without a cycle) is attached to the cycle that settles the order; returns its total. */
    private function takeIntoCycle(Order $order, Cycle $cycle): float
    {
        $lines = LedgerEntry::where('order_id', $order->id)->whereIn('type', ['self', 'sponsor'])->whereNull('cycle_id');
        $sum = (float) (clone $lines)->sum('amount');
        $lines->update(['cycle_id' => $cycle->id]);

        if (LockedIncome::ready()) {
            LockedIncome::where('order_id', $order->id)->whereNull('cycle_id')->update(['cycle_id' => $cycle->id]);
        }

        return $sum;
    }

    private function postSelfAndSponsor(Order $order, ?Cycle $cycle): float
    {
        $paid = 0.0;
        $bv = (float) $order->bv;

        $selfAmt = round($bv * $this->selfPct, 2);
        if ($selfAmt > 0 && ! LedgerEntry::where('order_id', $order->id)->where('type', 'self')->exists()) {
            LedgerEntry::create([
                'member_id' => $order->member_id,
                'source_member_id' => $order->member_id,
                'order_id' => $order->id,
                'cycle_id' => $cycle?->id,
                'type' => 'self',
                'amount' => $selfAmt,
                'description' => "Self income on order {$order->order_code}",
            ]);
            $paid += $selfAmt;
        }

        if ($order->member->sponsor_id && $order->member->sponsor) {
            $sponsorAmt = round($bv * $this->sponsorPct, 2);
            $decided = LedgerEntry::where('order_id', $order->id)->where('type', 'sponsor')->exists()
                || (LockedIncome::ready() && LockedIncome::where('order_id', $order->id)->where('type', 'sponsor')->exists());

            if ($decided) {
                // Already paid, or already recorded as lost, when the payment was approved: decided once.
            } elseif ($sponsorAmt > 0 && ! $this->sponsorQualifies($order->member->sponsor, $order)) {
                // Not paid, and not given to anyone else: the company keeps it. Recorded so it can be reported and shown.
                $this->lockSponsorIncome($order->member->sponsor, $order, $cycle, $sponsorAmt);
            } elseif ($sponsorAmt > 0) {
                LedgerEntry::create([
                    'member_id' => $order->member->sponsor_id,
                    'source_member_id' => $order->member_id,
                    'order_id' => $order->id,
                    'cycle_id' => $cycle?->id,
                    'type' => 'sponsor',
                    'amount' => $sponsorAmt,
                    'description' => "Sponsor income on order {$order->order_code}",
                ]);
                $paid += $sponsorAmt;
            }
        }

        return $paid;
    }

    /** Walk from the buying member up to the root, crediting each ancestor's left/right leg. */
    private function creditLegTotals(Order $order): void
    {
        $current = $order->member;

        while ($current->placement_id) {
            $parent = $current->placementParent;
            $side = $current->position === 'left' ? 'left' : 'right';
            $field = "{$side}_bv";

            $legTotal = MemberLegTotal::firstOrCreate(['member_id' => $parent->id]);
            $legTotal->increment($field, (float) $order->bv);

            $this->newBvThisRun[$parent->id][$side] = ($this->newBvThisRun[$parent->id][$side] ?? 0.0) + (float) $order->bv;

            $current = $parent;
        }
    }

    /**
     * Dual-Layer Circuit Breaker & Solvency Protection:
     * 1. Layer-Level Breaker: matching paid on a layer cannot exceed breakerPct of that layer's *new* BV.
     * 2. Global Solvency Breaker: aggregate matching across all layers cannot exceed available cycle Pool BV
     *    (poolBv - self/sponsor paid). Guarantees the company NEVER loses money or overpays under any scenario.
     */
    private function runMatching(Cycle $cycle, float $poolBv = INF, float $paidSoFar = 0.0): float
    {
        $totalPaid = 0.0;
        $isoYear = (int) $cycle->period_end->format('o');
        $isoWeek = (int) $cycle->period_end->format('W');
        $pendingPayouts = [];
        $grossTotalAcrossNetwork = 0.0;

        $ownTracked = BusinessDay::ownMatchReady();

        foreach (MemberLegTotal::all() as $legTotal) {
            $matchedNow = min((float) $legTotal->left_bv, (float) $legTotal->right_bv);
            $newlyMatched = $matchedNow - (float) $legTotal->matched_bv;
            // What the member's OWN match (level 1) has still to be paid on. Normally the same as newlyMatched; it grows
            // while a member placed directly under them is not active, and is paid once that member is active.
            $ownPending = $ownTracked ? $matchedNow - (float) $legTotal->own_matched_bv : $newlyMatched;

            if ($newlyMatched <= 0 && $ownPending <= 0) {
                continue;
            }

            $node = Member::find($legTotal->member_id);

            // A member's own match needs both members placed directly under them (the head of each leg) to be active.
            $headsActive = ! $ownTracked || $this->bothHeadsActive($node);
            $ownBase = ! $node || $node->status !== 'active' || $headsActive ? max(0.0, $ownPending) : 0.0;
            if ($node && $node->status !== 'active') {
                $ownBase = max(0.0, $newlyMatched);   // a member who is not active loses their own slot, it is not deferred
            }

            $legTotal->update(array_filter([
                'matched_bv' => $newlyMatched > 0 ? $matchedNow : null,
                // Moves forward when the amount is paid (heads active) or lost (the member is not active); waits otherwise.
                'own_matched_bv' => ($ownTracked && ($headsActive || ! $node || $node->status !== 'active')) ? $matchedNow : null,
            ], fn ($v) => $v !== null));

            $newBv = ($this->newBvThisRun[$legTotal->member_id]['left'] ?? 0.0)
                + ($this->newBvThisRun[$legTotal->member_id]['right'] ?? 0.0);
            $newBv = max($newBv, $ownBase);

            // v2 §4 Eligibility: below this layer's minimum volume, the match still consumes BV
            // (carry-forward is unaffected) but the payout is forfeited to the company outright —
            // not deferred, not retried next cycle.
            if (! $this->isEligible($node, $newBv)) {
                continue;
            }

            // The matched member and the people above them inside the level window; when the window does not reach the
            // root of the tree, the root takes the window's last slot (the root is never outside it).
            $payees = $this->withRoot($node, $this->cascadePayees($node));

            $gross = [];
            $grossTotal = 0.0;
            foreach ($payees as $item) {
                // A member who has not paid yet gets no matching income (unless allowed); the others above are unaffected.
                $isRoot = $item['root'] ?? false;
                $pct = isset($this->levelPcts[$item['level']]) ? ($this->levelPcts[$item['level']] / 100) : $this->matchingPct;
                // The member's own slot (level 1) is paid on its own amount; every other slot on the newly matched volume.
                $base = ($ownTracked && $item['level'] === 1 && $item['member']->id === $node->id) ? $ownBase : $newlyMatched;
                $amt = round($base * $pct, 2);

                if (! $this->mayEarn($item['member'], $this->inactiveEarnsMatching)) {
                    // Not paid, but shown to the member: what they missed by not having bought a plan yet.
                    $this->lockIncome($item['member'], $node, $cycle, (int) $item['level'], $amt);

                    continue;
                }

                if ($amt <= 0) {
                    continue;
                }

                $gross[] = ['member' => $item['member'], 'level' => $item['level'], 'amount' => $amt, 'root' => $isRoot];
                $grossTotal += $amt;
            }

            if ($grossTotal <= 0) {
                continue;
            }

            // Layer-level circuit breaker: cannot exceed breakerPct of this layer's new BV
            $cap = round($newBv * $this->breakerPct, 2);
            $scale = $grossTotal > $cap ? ($cap > 0 ? $cap / $grossTotal : 0.0) : 1.0;

            foreach ($gross as $g) {
                $scaledAmt = round($g['amount'] * $scale, 2);

                if ($scaledAmt > 0) {
                    $pendingPayouts[] = [
                        'payee' => $g['member'],
                        'source' => $node,
                        'gross' => $scaledAmt,
                        'level' => $g['level'],
                        'root' => $g['root'],
                    ];
                    $grossTotalAcrossNetwork += $scaledAmt;
                }
            }
        }

        if (empty($pendingPayouts)) {
            return 0.0;
        }

        // Global Cycle Solvency Circuit Breaker:
        // Total matching paid across the network must never exceed available Pool BV budget.
        $availableBudget = is_infinite($poolBv) ? INF : max(0.0, $poolBv - $paidSoFar);
        $networkScale = ($availableBudget < $grossTotalAcrossNetwork && $grossTotalAcrossNetwork > 0)
            ? ($availableBudget / $grossTotalAcrossNetwork)
            : 1.0;

        // When the pool is the limit, the lines are shared out to the exact paisa: rounding each line on its own to the
        // nearest paisa could add up to a few paise more than the pool holds.
        $finalAmounts = $networkScale < 1.0
            ? $this->shareOut(array_map(fn (array $p) => $p['gross'] * $networkScale, $pendingPayouts), $availableBudget)
            : array_map(fn (array $p) => round($p['gross'], 2), $pendingPayouts);

        foreach ($pendingPayouts as $i => $p) {
            if ($finalAmounts[$i] > 0) {
                $totalPaid += $this->payMatching($p['payee'], $p['source'], $finalAmounts[$i], $p['level'], $cycle, $isoYear, $isoWeek, $p['root']);
            }
        }

        return $totalPaid;
    }

    /**
     * Turns exact shares of a fixed budget into whole-paise amounts that never add up to more than the budget. Every
     * share is first cut down to whole paise; the few paise that leaves over go, one each, to the shares that lost the
     * biggest fraction. No share ends up more than one paisa away from its exact value.
     *
     * @param  array<int, float>  $amounts
     * @return array<int, float>
     */
    private function shareOut(array $amounts, float $budget): array
    {
        $paise = [];
        $fractions = [];

        foreach ($amounts as $key => $amount) {
            // Rounding to 4 places only removes floating-point noise (1234.99999999 paise is 1235 paise, not 1234).
            $exact = max(0.0, round($amount * 100, 4));
            $paise[$key] = (int) floor($exact);
            $fractions[$key] = $exact - $paise[$key];
        }

        $left = (int) floor(round($budget * 100, 4)) - array_sum($paise);
        arsort($fractions);

        foreach ($fractions as $key => $fraction) {
            if ($left <= 0 || $fraction <= 0) {
                break;
            }

            $paise[$key]++;
            $left--;
        }

        return array_map(fn (int $p) => $p / 100, $paise);
    }

    /** True when the members placed directly under this one, on the left and on the right, have both paid. */
    private function bothHeadsActive(?Member $node): bool
    {
        if (! $node) {
            return false;
        }

        $heads = Member::where('placement_id', $node->id)->whereIn('position', ['left', 'right'])->get();

        return $heads->where('position', 'left')->where('status', 'active')->isNotEmpty()
            && $heads->where('position', 'right')->where('status', 'active')->isNotEmpty();
    }

    /**
     * Sponsor income on a purchase is paid only if the sponsor was active by the end (23:59, India time) of the day the
     * buyer paid. A sponsor who activates the next day earns from that day on. The admin switch for non-active members
     * overrides this. A sponsor with no activation date on record (from before this rule) is treated as qualified.
     */
    private function sponsorQualifies(?Member $sponsor, Order $order): bool
    {
        if (! $sponsor) {
            return false;
        }

        if ($this->inactiveEarnsSponsor) {
            return true;
        }

        if ($sponsor->status !== 'active') {
            return false;
        }

        if (! $sponsor->activated_at) {
            return true;
        }

        $bought = $order->payment?->paid_at ?? $order->payment?->verified_at ?? $order->created_at;

        return BusinessDay::date($sponsor->activated_at) <= BusinessDay::date($bought);
    }

    private function lockSponsorIncome(Member $sponsor, Order $order, ?Cycle $cycle, float $amount): void
    {
        if (! LockedIncome::ready()) {
            return;
        }

        LockedIncome::create([
            'member_id' => $sponsor->id,
            'source_member_id' => $order->member_id,
            'cycle_id' => $cycle?->id,
            'order_id' => $order->id,
            'type' => 'sponsor',
            'level' => 1,
            'amount' => $amount,
            'description' => "Sponsor income on order {$order->order_code} (your account was not active that day)",
        ]);
    }

    /** Remembers matching income a member could not receive because they have not bought a plan. Never paid. */
    private function lockIncome(?Member $member, Member $source, Cycle $cycle, int $level, float $amount): void
    {
        if (! $member || $amount <= 0 || $member->status === 'active' || ! LockedIncome::ready()) {
            return;
        }

        LockedIncome::create([
            'member_id' => $member->id,
            'source_member_id' => $source->id,
            'cycle_id' => $cycle->id,
            'type' => 'matching',
            'level' => $level,
            'amount' => $amount,
            'description' => "Matching (level {$level}) from {$source->member_code}",
        ]);
    }

    /** True when the gate is off, or this layer's own new BV this cycle meets its minimum. */
    private function isEligible(Member $node, float $newBv): bool
    {
        if (empty($this->eligibilityMinVolumes)) {
            return true;
        }

        $layer = max(1, $this->memberDepth($node));
        $minRequired = $this->eligibilityMinVolumes[$layer] ?? $this->eligibilityMinVolumes['fallback'] ?? 0.0;

        return $minRequired <= 0 || $newBv >= $minRequired;
    }

    /** Generations below the root, counted from the member's own placement path (root = 0). */
    private function memberDepth(Member $node): int
    {
        return $node->path ? substr_count(trim($node->path, '.'), '.') + 1 : 0;
    }

    /**
     * The matching member (level 1) plus up to (cascadeDepth - 1) placement ancestors above them.
     *
     * @return array<int, array{member: Member, level: int}>
     */
    private function cascadePayees(Member $node): array
    {
        $payees = [['member' => $node, 'level' => 1]];
        $current = $node;

        for ($i = 1; $i < $this->cascadeDepth && $current->placement_id; $i++) {
            $current = $current->placementParent;
            $payees[] = ['member' => $current, 'level' => $i + 1];
        }

        return $payees;
    }

    /**
     * Keeps the root of the matched member's tree inside the level window. When the window stops short of the root,
     * the root takes the LAST slot (so the number of people paid never changes) and is paid that level's normal rate;
     * the people nearest the event keep their own slots. The root is the first id on the member's placement path. A
     * root already inside the window is left where it is, so nobody is paid twice. A window of one slot is never
     * given to the root (it belongs to the matched member). If the root cannot be found (broken data) nothing is
     * invented.
     *
     * @param  array<int, array{member: Member, level: int}>  $payees
     * @return array<int, array{member: Member, level: int, root?: bool}>
     */
    private function withRoot(Member $node, array $payees): array
    {
        if (! CompensationSettings::rootAlwaysPaid() || ! $node->placement_id || ! $node->path || count($payees) < 2) {
            return $payees;
        }

        $ids = array_values(array_filter(explode('.', (string) $node->path), fn ($v) => $v !== ''));
        $rootId = (int) ($ids[0] ?? 0);

        if ($rootId < 1 || collect($payees)->contains(fn ($p) => $p['member']->id === $rootId)) {
            return $payees;
        }

        $root = Member::find($rootId);

        // Only a member who really is the top of this tree (no placement parent) counts as the root.
        if (! $root || $root->placement_id !== null) {
            return $payees;
        }

        $lastKey = array_key_last($payees);
        $payees[$lastKey] = ['member' => $root, 'level' => $payees[$lastKey]['level'], 'root' => true];

        return $payees;
    }

    /** $grossAmt is this payee's share after the v2 circuit breaker has already been applied. */
    private function payMatching(Member $payee, Member $sourceNode, float $grossAmt, int $level, Cycle $cycle, int $isoYear, int $isoWeek, bool $isRoot = false): float
    {
        $monthPaid = (float) LedgerEntry::where('member_id', $payee->id)
            ->where('type', 'matching')
            ->whereMonth('created_at', $cycle->period_end->month)
            ->whereYear('created_at', $cycle->period_end->year)
            ->sum('amount');

        $weekly = MemberWeeklyTotal::firstOrCreate([
            'member_id' => $payee->id,
            'iso_year' => $isoYear,
            'iso_week' => $isoWeek,
        ]);

        $monthlyRemaining = $this->monthlyCap > 0 ? max(0, $this->monthlyCap - $monthPaid) : INF;
        $weeklyRemaining = $this->weeklyCap > 0 ? max(0, $this->weeklyCap - (float) $weekly->matched_total) : INF;

        $payAmt = round(min($grossAmt, $monthlyRemaining, $weeklyRemaining), 2);

        if ($payAmt <= 0) {
            return 0.0;
        }

        LedgerEntry::create([
            'member_id' => $payee->id,
            'source_member_id' => $sourceNode->id,
            'cycle_id' => $cycle->id,
            'type' => 'matching',
            'amount' => $payAmt,
            // Reports read the level back out of this text ("Level N"), so every wording keeps it.
            'description' => match (true) {
                $isRoot => "Root matching (level {$level}, always in the window) from {$sourceNode->member_code}",
                // The member's own two legs matched: "from <their own code>" would only confuse them.
                $payee->id === $sourceNode->id => "Matching on your own left and right legs (Level {$level})",
                default => "Matching cascade (Level {$level}) from {$sourceNode->member_code}",
            },
        ]);

        $weekly->increment('matched_total', $payAmt);

        return $payAmt;
    }

    /** Rank pool: target is rankPoolPct of poolBv, but only what's left after Self+Sponsor+Matching. */
    private function runRankPool(Cycle $cycle, float $poolBv, float $paidSoFar): float
    {
        $target = round($poolBv * $this->rankPoolPct, 2);
        $budget = min($target, max(0, $poolBv - $paidSoFar));

        // Ranks are worked out first, whether or not there is money to share: a member who has reached a rank holds
        // it even in a cycle where the rank pool is empty.
        $ranksDesc = Rank::orderByDesc('matched_bv_threshold')->get();
        $qualifiers = collect();

        foreach (Member::where('status', 'active')->with('legTotal')->get() as $member) {
            if (! $member->legTotal || ! $member->isActiveThisMonth()) {
                continue;
            }

            $best = $ranksDesc->first(fn (Rank $rank) => (float) $member->legTotal->matched_bv >= (float) $rank->matched_bv_threshold
                && $member->activeDirectSponsoredCount() >= $rank->min_active_directs);

            if ($best) {
                $qualifiers->push(['member' => $member, 'rank' => $best]);
                $member->update(['rank' => $best->name]);
            }
        }

        $totalShares = $qualifiers->sum(fn ($q) => $q['rank']->share);

        if ($budget <= 0 || $totalShares <= 0) {
            return 0.0;
        }

        $perShare = $budget / $totalShares;
        $totalPaid = 0.0;
        // Shared out to the exact paisa, so the shares cannot add up to more than the pool.
        $amounts = $this->shareOut($qualifiers->map(fn ($q) => $perShare * $q['rank']->share)->all(), $budget);

        foreach ($qualifiers as $i => $q) {
            $amt = $amounts[$i];

            if ($amt <= 0) {
                continue;
            }

            LedgerEntry::create([
                'member_id' => $q['member']->id,
                'cycle_id' => $cycle->id,
                'type' => 'rank',
                'amount' => $amt,
                'description' => "Rank pool — {$q['rank']->name}",
            ]);

            $totalPaid += $amt;
        }

        return $totalPaid;
    }
}
