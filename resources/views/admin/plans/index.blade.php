@extends('layouts.admin')

@section('title', 'Plans')

@section('content')
    @php
        $inr = fn ($n) => '₹' . number_format($n, 0);
        $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 1), '0'), '.');
        $can = fn (string $r) => auth()->user()->canAccessRoute($r);
        $cascadePct = !empty($levelPcts) ? array_sum($levelPcts) : ($matchingPct * $cascadeDepth);
        // Everything a card needs, worked out once per plan.
        $cards = $plans->map(function ($p) use ($costPct, $selfPct, $sponsorPct, $cascadePct) {
            $cost = $p->costForQty();
            $limit = $p->price * $costPct / 100;
            [$benefits, $goods] = $p->products->partition(fn ($x) => (bool) $x->category?->is_free);

            return (object) [
                'plan' => $p, 'cost' => $cost, 'limit' => $limit,
                'over' => $p->is_active && $cost > $limit,
                'costShare' => $limit > 0 ? min(100, $cost / $limit * 100) : 0,
                'gst' => $p->gstAmount(), 'gstPct' => $p->gstPct(), 'total' => $p->totalPayable(),
                'self' => $p->bv * $selfPct / 100, 'sponsor' => $p->bv * $sponsorPct / 100, 'levels' => $p->bv * $cascadePct / 100,
                'goods' => $goods, 'benefits' => $benefits,
                'noGst' => $p->products->filter(fn ($x) => $x->gst_pct === null)->count(),
            ];
        });
    @endphp
    @include('admin.partials.catalog-ui')

    <style>
        .pl-card { background: #fff; border: 1px solid var(--bs-border-color); border-radius: 1rem; height: 100%; display: flex; flex-direction: column; transition: box-shadow .15s, border-color .15s; }
        .pl-card:hover { box-shadow: 0 10px 28px rgba(15, 23, 42, .08); border-color: rgba(79, 70, 229, .25); }
        .pl-card.is-off { background: #fbfcfe; }
        .pl-card.is-off .pl-top, .pl-card.is-off .pl-body { opacity: .7; }
        .pl-card.is-over { border-color: var(--bs-warning-border-subtle); }
        .pl-top { padding: 1.1rem 1.15rem .9rem; border-bottom: 1px dashed var(--bs-border-color); }
        .pl-name { font-size: 1.1rem; font-weight: 700; letter-spacing: -.01em; }
        .pl-region { font-size: .72rem; color: var(--bs-secondary-color); }
        .pl-total { font-size: 1.85rem; font-weight: 800; line-height: 1; letter-spacing: -.02em; font-variant-numeric: tabular-nums; }
        .pl-break { font-size: .76rem; color: var(--bs-secondary-color); font-variant-numeric: tabular-nums; }
        .pl-body { padding: .95rem 1.15rem; display: flex; flex-direction: column; gap: .95rem; flex-grow: 1; }
        .pl-metrics { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; }
        .pl-metric { background: #f8fafc; border-radius: .7rem; padding: .55rem .65rem; min-width: 0; }
        .pl-metric .k { font-size: .66rem; text-transform: uppercase; letter-spacing: .05em; color: var(--bs-secondary-color); font-weight: 600; }
        .pl-metric .v { font-weight: 700; font-size: .95rem; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .pl-metric .s { font-size: .68rem; color: var(--bs-secondary-color); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pl-bar { height: 5px; border-radius: 9px; background: #e2e8f0; overflow: hidden; margin-top: .35rem; }
        .pl-bar > span { display: block; height: 100%; border-radius: 9px; background: #10b981; }
        .pl-bar.over > span { background: #f59e0b; }
        .pl-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; color: #64748b; margin-bottom: .4rem; }
        .pl-inside summary { list-style: none; cursor: pointer; }
        .pl-inside summary::-webkit-details-marker { display: none; }
        .pl-inside .more { font-size: .76rem; color: var(--bs-primary); font-weight: 500; }
        .pl-inside[open] .more .show { display: none; } .pl-inside:not([open]) .more .hide { display: none; }
        .pl-preview { font-size: .8rem; color: #334155; line-height: 1.5; }
        .pl-group { font-size: .68rem; font-weight: 600; color: var(--bs-secondary-color); margin: .6rem 0 .3rem; }
        .pl-chip { display: inline-flex; align-items: center; gap: .25rem; font-size: .72rem; padding: .18rem .5rem; border-radius: 99px; background: #f1f5f9; color: #334155; }
        .pl-chip.free { background: #ecfdf5; color: #047857; }
        .pl-chip b { font-weight: 700; }
        .pl-split { display: flex; height: 8px; border-radius: 9px; overflow: hidden; background: #e2e8f0; }
        .pl-legend { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .4rem; margin-top: .5rem; }
        .pl-legend div { font-size: .7rem; color: var(--bs-secondary-color); line-height: 1.25; }
        .pl-legend b { display: block; font-size: .9rem; color: var(--bs-body-color); font-variant-numeric: tabular-nums; }
        .pl-legend i { display: inline-block; width: .5rem; height: .5rem; border-radius: 2px; margin-right: .3rem; }
        .c-buyer { background: #10b981; } .c-sponsor { background: #0ea5e9; } .c-levels { background: #8b5cf6; }
        .pl-note { font-size: .76rem; border-radius: .6rem; padding: .45rem .65rem; line-height: 1.4; }
        .pl-note.warn { background: var(--bs-warning-bg-subtle); color: var(--bs-warning-text-emphasis); }
        .pl-note.off { background: #f1f5f9; color: #475569; }
        .pl-foot { display: flex; gap: .4rem; padding: .8rem 1.15rem; border-top: 1px solid var(--bs-border-color); background: #fcfcfd; border-radius: 0 0 1rem 1rem; }
        details.pl-levels summary { cursor: pointer; font-size: .74rem; color: var(--bs-primary); list-style: none; margin-top: .4rem; }
        details.pl-levels summary::-webkit-details-marker { display: none; }
    </style>

    <div class="cx-head">
        <div>
            <h2>Plans</h2>
            <p>A plan is a bundle of products that members buy. Its <strong>price</strong> is before tax (GST is added on top at checkout),
                and its <strong>BV</strong> is the part of each sale shared out as member income.</p>
        </div>
        <div class="cx-actions">
            @if ($can('admin.reports.levels'))<a href="{{ route('admin.reports.levels') }}" class="btn btn-outline-primary"><i class="bi bi-diagram-3 me-1"></i>Level distribution</a>@endif
            @if ($can('admin.plans.import'))<a href="{{ route('admin.plans.import') }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Bulk upload</a>@endif
            @if ($can('admin.plans.create'))<a href="{{ route('admin.plans.create', $regionId ? ['region' => $regionId] : []) }}" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>New plan</a>@endif
        </div>
    </div>

    <div class="cx-stats">
        <button type="button" class="cx-stat" data-cx-stat="#planViews" data-filter="all">
            <span class="ic ic-indigo"><i class="bi bi-layers"></i></span>
            <span><span class="k d-block">All plans</span><span class="v">{{ $stats['total'] }}</span></span>
        </button>
        <button type="button" class="cx-stat" data-cx-stat="#planViews" data-filter="active">
            <span class="ic ic-green"><i class="bi bi-check2-circle"></i></span>
            <span><span class="k d-block">Active</span><span class="v">{{ $stats['active'] }}</span></span>
        </button>
        <button type="button" class="cx-stat" data-cx-stat="#planViews" data-filter="inactive">
            <span class="ic ic-slate"><i class="bi bi-pause-circle"></i></span>
            <span><span class="k d-block">Switched off</span><span class="v">{{ $stats['inactive'] }}</span></span>
        </button>
        <button type="button" class="cx-stat {{ $stats['attention'] ? 'warn' : '' }}" data-cx-stat="#planViews" data-filter="attention">
            <span class="ic {{ $stats['attention'] ? 'ic-amber' : 'ic-slate' }}"><i class="bi bi-exclamation-triangle"></i></span>
            <span><span class="k d-block">Needs attention</span><span class="v">{{ $stats['attention'] }}</span></span>
        </button>
    </div>

    @include('admin.partials.region-filter')

    @if ($plans->isEmpty())
        <div class="cx-panel">
            <div class="cx-empty">
                <i class="bi bi-layers"></i>
                <div class="fw-semibold text-body mb-1">No plans yet</div>
                <div class="mb-3">Plans are what members buy. Add products first, then bundle them into a plan.</div>
                @if ($can('admin.plans.create'))<a href="{{ route('admin.plans.create') }}" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>Create your first plan</a>@endif
            </div>
        </div>
    @else
        <div class="cx-panel mb-3">
            <div class="cx-toolbar border-0">
                <div class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
                    <div class="cx-search">
                        <i class="bi bi-search"></i>
                        <input type="search" class="form-control form-control-sm" placeholder="Search by plan or product…" data-cx-search="#planViews" autocomplete="off">
                    </div>
                    <div class="cx-seg" data-cx-filter="#planViews">
                        <button type="button" class="active" data-filter="all">All</button>
                        <button type="button" data-filter="active">Active</button>
                        <button type="button" data-filter="inactive">Switched off</button>
                        <button type="button" data-filter="attention">Needs attention<span class="n">{{ $stats['attention'] }}</span></button>
                    </div>
                </div>
                <div class="cx-seg" role="tablist">
                    <button type="button" class="active" data-bs-toggle="pill" data-bs-target="#tab-cards" role="tab"><i class="bi bi-grid me-1"></i>Cards</button>
                    <button type="button" data-bs-toggle="pill" data-bs-target="#tab-compare" role="tab"><i class="bi bi-table me-1"></i>Compare</button>
                </div>
            </div>
        </div>

        <div class="tab-content" id="planViews" data-cx-page-size="12" data-cx-sizes="6,12,24,48">
            {{-- Cards --}}
            <div class="tab-pane fade show active" id="tab-cards" role="tabpanel">
                <div class="row g-3">
                    @foreach ($cards as $c)
                        @php
                            $p = $c->plan;
                            $tags = [$p->is_active ? 'active' : 'inactive'];
                            if ($c->over) $tags[] = 'attention';
                            $preview = $c->goods->concat($c->benefits)->take(3)->pluck('name');
                            $rest = $p->products->count() - $preview->count();
                            $bv = max(1, (float) $p->bv);
                        @endphp
                        <div class="col-md-6 col-xxl-4"
                             data-search="{{ strtolower($p->name.' '.$p->products->pluck('name')->join(' ')) }}"
                             data-tags="{{ implode(' ', $tags) }}">
                            <div class="pl-card {{ $p->is_active ? '' : 'is-off' }} {{ $c->over ? 'is-over' : '' }}">
                                <div class="pl-top">
                                    <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                        <div class="min-w-0">
                                            <div class="pl-name text-truncate" title="{{ $p->name }}">{{ $p->name }}</div>
                                            <div class="pl-region"><i class="bi bi-geo-alt me-1"></i>{{ $p->region?->name }}</div>
                                        </div>
                                        <span class="cx-status {{ $p->is_active ? '' : 'off' }}">{{ $p->is_active ? 'Active' : 'Switched off' }}</span>
                                    </div>
                                    <div class="pl-region mb-1">Member pays</div>
                                    <div class="pl-total">{{ $inr($c->total) }}</div>
                                    <div class="pl-break mt-1">{{ $inr($p->price) }} price + {{ $inr($c->gst) }} GST <span class="text-body-tertiary">({{ $pct($c->gstPct) }}%)</span></div>
                                </div>

                                <div class="pl-body">
                                    <div class="pl-metrics">
                                        <div class="pl-metric">
                                            <div class="k">BV</div>
                                            <div class="v text-primary">{{ $inr($p->bv) }}</div>
                                            <div class="s">{{ $p->price > 0 ? $pct($p->bv / $p->price * 100) : 0 }}% of price</div>
                                        </div>
                                        <div class="pl-metric">
                                            <div class="k">Items</div>
                                            <div class="v">{{ $p->products->count() }}</div>
                                            <div class="s">{{ $c->goods->count() }} paid · {{ $c->benefits->count() }} free</div>
                                        </div>
                                        <div class="pl-metric" title="Product cost {{ $inr($c->cost) }} of its {{ $inr($c->limit) }} limit ({{ $pct($costPct) }}% of price)">
                                            <div class="k">Cost</div>
                                            <div class="v {{ $c->over ? 'text-warning-emphasis' : '' }}">{{ $inr($c->cost) }}</div>
                                            <div class="pl-bar {{ $c->over ? 'over' : '' }}"><span style="width: {{ round($c->costShare) }}%"></span></div>
                                            <div class="s mt-1">of {{ $inr($c->limit) }} limit</div>
                                        </div>
                                    </div>

                                    @if ($c->over)
                                        <div class="pl-note warn"><i class="bi bi-exclamation-triangle-fill me-1"></i>Product cost is {{ $inr($c->cost - $c->limit) }} over its limit. <strong>Review pricing.</strong></div>
                                    @elseif (! $p->is_active)
                                        <div class="pl-note off"><i class="bi bi-pause-circle me-1"></i>Switched off. Members cannot buy it.</div>
                                    @endif
                                    @if ($c->noGst)
                                        <div class="pl-note warn"><i class="bi bi-exclamation-circle me-1"></i>GST rate missing on {{ $c->noGst }} {{ Str::plural('product', $c->noGst) }}, so it is charged no GST.
                                            @if ($can('admin.products.index'))<a href="{{ route('admin.products.index') }}" class="alert-link">Fix in Products</a>@endif</div>
                                    @endif

                                    <details class="pl-inside">
                                        <summary>
                                            <div class="pl-label">What's inside</div>
                                            @if ($p->products->isEmpty())
                                                <div class="pl-preview text-body-tertiary">No products added yet.</div>
                                            @else
                                                <div class="pl-preview">{{ $preview->join(', ') }}@if ($rest > 0)<span class="text-body-tertiary"> and {{ $rest }} more</span>@endif</div>
                                                <span class="more"><span class="show">Show all {{ $p->products->count() }} items <i class="bi bi-chevron-down"></i></span><span class="hide">Show less <i class="bi bi-chevron-up"></i></span></span>
                                            @endif
                                        </summary>
                                        @if ($c->goods->isNotEmpty())
                                            <div class="pl-group">Products</div>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($c->goods as $prod)<span class="pl-chip"><b>{{ $prod->pivot->qty }}×</b>{{ $prod->name }}</span>@endforeach
                                            </div>
                                        @endif
                                        @if ($c->benefits->isNotEmpty())
                                            <div class="pl-group">Free benefits</div>
                                            <div class="d-flex flex-wrap gap-1">
                                                @foreach ($c->benefits as $prod)<span class="pl-chip free">@if ($prod->pivot->qty > 1)<b>{{ $prod->pivot->qty }}×</b>@endif{{ $prod->name }}</span>@endforeach
                                            </div>
                                        @endif
                                    </details>

                                    <div>
                                        <div class="pl-label">Member income from one sale</div>
                                        <div class="pl-split" title="Share of BV">
                                            <span class="c-buyer" style="width: {{ $c->self / $bv * 100 }}%"></span>
                                            <span class="c-sponsor" style="width: {{ $c->sponsor / $bv * 100 }}%"></span>
                                            <span class="c-levels" style="width: {{ $c->levels / $bv * 100 }}%"></span>
                                        </div>
                                        <div class="pl-legend">
                                            <div><i class="c-buyer"></i>Buyer {{ $pct($selfPct) }}%<b>{{ $inr($c->self) }}</b></div>
                                            <div><i class="c-sponsor"></i>Sponsor {{ $pct($sponsorPct) }}%<b>{{ $inr($c->sponsor) }}</b></div>
                                            <div><i class="c-levels"></i>Levels, up to<b>{{ $inr($c->levels) }}</b></div>
                                        </div>
                                        @if (! empty($levelPcts))
                                            <details class="pl-levels">
                                                <summary>See the {{ count($levelPcts) }} levels <i class="bi bi-chevron-down"></i></summary>
                                                <div class="d-flex flex-wrap gap-1 mt-2">
                                                    @foreach ($levelPcts as $lvl => $lp)
                                                        <span class="pl-chip">L{{ $lvl }} · {{ $pct($lp) }}% · <b>{{ $inr($p->bv * $lp / 100) }}</b></span>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                </div>

                                <div class="pl-foot">
                                    @if ($can('admin.plans.edit'))
                                        <a href="{{ route('admin.plans.edit', $p) }}" class="btn btn-sm btn-primary flex-grow-1"><i class="bi bi-pencil me-1"></i>Edit plan</a>
                                    @endif
                                    @if ($can('admin.plans.create'))
                                        <a href="{{ route('admin.plans.create', ['clone' => $p->id]) }}" class="btn btn-sm btn-outline-secondary" title="Open the new-plan form filled from this plan, so you can change it before saving"><i class="bi bi-copy me-1"></i>Clone</a>
                                    @endif
                                    @if ($can('admin.plans.toggle'))
                                        <form method="POST" action="{{ route('admin.plans.toggle', $p) }}" onsubmit="return confirm('{{ $p->is_active ? 'Switch off this plan? Members will no longer be able to buy it.' : 'Switch this plan back on?' }}')">
                                            @csrf @method('PUT')
                                            <button class="btn btn-sm {{ $p->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}">
                                                <i class="bi bi-{{ $p->is_active ? 'pause-circle' : 'play-circle' }} me-1"></i>{{ $p->is_active ? 'Switch off' : 'Switch on' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Compare table --}}
            <div class="tab-pane fade" id="tab-compare" role="tabpanel">
                <div class="cx-panel">
                    <div class="cx-toolbar">
                        <div>
                            <div class="fw-semibold">Compare all plans</div>
                            <div class="cx-sub">What each plan costs and pays out per sale. Click a column heading to sort.</div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover cx-table" data-sortable>
                            <thead>
                                <tr>
                                    <th class="ps-cx" data-sort-key="text">Plan</th>
                                    <th class="text-end" data-sort-key="number">Price</th>
                                    <th class="text-end" data-sort-key="number">GST</th>
                                    <th class="text-end" data-sort-key="number">Member pays</th>
                                    <th class="text-end" data-sort-key="number">BV</th>
                                    <th class="text-end" data-sort-key="number">Product cost</th>
                                    <th class="text-end" data-sort-key="number">Buyer</th>
                                    <th class="text-end" data-sort-key="number">Sponsor</th>
                                    <th class="text-end" data-sort-key="number">Levels ({{ $cascadeDepth }})</th>
                                    <th class="pe-cx" data-sort-key="text">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cards as $c)
                                    @php
                                        $p = $c->plan;
                                        $tags = [$p->is_active ? 'active' : 'inactive'];
                                        if ($c->over) $tags[] = 'attention';
                                    @endphp
                                    <tr data-search="{{ strtolower($p->name.' '.$p->products->pluck('name')->join(' ')) }}" data-tags="{{ implode(' ', $tags) }}">
                                        <td class="ps-cx" data-sort-value="{{ strtolower($p->name) }}">
                                            @if ($can('admin.plans.edit'))
                                                <a href="{{ route('admin.plans.edit', $p) }}" class="cx-name text-decoration-none">{{ $p->name }}</a>
                                            @else
                                                <span class="cx-name">{{ $p->name }}</span>
                                            @endif
                                            <div class="cx-sub">{{ $p->region?->name }} · {{ $p->products->count() }} {{ Str::plural('item', $p->products->count()) }}</div>
                                        </td>
                                        <td class="cx-num" data-sort-value="{{ $p->price }}">{{ $inr($p->price) }}</td>
                                        <td class="cx-num text-secondary" data-sort-value="{{ $c->gst }}">{{ $inr($c->gst) }} <span class="cx-sub">{{ $pct($c->gstPct) }}%</span></td>
                                        <td class="cx-num fw-bold" data-sort-value="{{ $c->total }}">{{ $inr($c->total) }}</td>
                                        <td class="cx-num text-primary fw-semibold" data-sort-value="{{ $p->bv }}">{{ $inr($p->bv) }}</td>
                                        <td class="cx-num" data-sort-value="{{ $c->cost }}">
                                            <span class="{{ $c->over ? 'text-warning-emphasis fw-semibold' : '' }}">{{ $inr($c->cost) }}</span>
                                            <span class="cx-sub">/ {{ $inr($c->limit) }}</span>
                                            @if ($c->over)<span class="cx-pill warn ms-1">Over</span>@endif
                                        </td>
                                        <td class="cx-num" style="color: #059669;" data-sort-value="{{ $c->self }}">{{ $inr($c->self) }}</td>
                                        <td class="cx-num" style="color: #0284c7;" data-sort-value="{{ $c->sponsor }}">{{ $inr($c->sponsor) }}</td>
                                        <td class="cx-num" style="color: #6d28d9;" data-sort-value="{{ $c->levels }}">{{ $inr($c->levels) }}</td>
                                        <td class="pe-cx" data-sort-value="{{ $p->is_active ? 'a' : 'b' }}"><span class="cx-status {{ $p->is_active ? '' : 'off' }}">{{ $p->is_active ? 'Active' : 'Off' }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="cx-empty d-none" data-cx-empty="#planViews"><i class="bi bi-search"></i>No plans match.</div>
        </div>
        <div class="cx-pager standalone" data-cx-pager="#planViews"></div>
    @endif
@endsection
