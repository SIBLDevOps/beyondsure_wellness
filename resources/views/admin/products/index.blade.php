@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    @php
        $finance = auth()->user()->canSeeFinance();
        $canEdit = auth()->user()->canAccessRoute('admin.products.edit');
        $free = $products->filter(fn ($p) => $p->category?->is_free)->count();
        $inactive = $products->where('is_active', false)->count();
        $noGst = $products->whereNull('gst_pct')->count();
        $rate = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    @endphp
    @include('admin.partials.catalog-ui')

    <div class="cx-head">
        <div>
            <h2>Products</h2>
            <p>Everything that can go into a plan: paid products and free complimentary benefits.
                @if ($finance)<strong>Cost price</strong> feeds each plan's cost-limit check and <strong>GST</strong> is charged per product.@endif
                Benefit group and usage limit are shown to members only.</p>
        </div>
        @if ($canEdit)
            <div class="cx-actions">
                <a href="{{ route('admin.products.import') }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Bulk upload</a>
                <a href="{{ route('admin.products.create') }}" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>New product</a>
            </div>
        @endif
    </div>

    <div class="cx-stats">
        <button type="button" class="cx-stat" data-cx-stat="#productsTable" data-filter="all">
            <span class="ic ic-indigo"><i class="bi bi-box-seam"></i></span>
            <span><span class="k d-block">All items</span><span class="v">{{ $products->count() }}</span></span>
        </button>
        <button type="button" class="cx-stat" data-cx-stat="#productsTable" data-filter="paid">
            <span class="ic ic-sky"><i class="bi bi-bag"></i></span>
            <span><span class="k d-block">Paid products</span><span class="v">{{ $products->count() - $free }}</span></span>
        </button>
        <button type="button" class="cx-stat" data-cx-stat="#productsTable" data-filter="free">
            <span class="ic ic-green"><i class="bi bi-gift"></i></span>
            <span><span class="k d-block">Free benefits</span><span class="v">{{ $free }}</span></span>
        </button>
        @if ($finance)
            <button type="button" class="cx-stat {{ $noGst ? 'warn' : '' }}" data-cx-stat="#productsTable" data-filter="nogst">
                <span class="ic {{ $noGst ? 'ic-amber' : 'ic-slate' }}"><i class="bi bi-percent"></i></span>
                <span><span class="k d-block">GST not set</span><span class="v">{{ $noGst }}</span></span>
            </button>
        @else
            <button type="button" class="cx-stat" data-cx-stat="#productsTable" data-filter="inactive">
                <span class="ic ic-slate"><i class="bi bi-pause-circle"></i></span>
                <span><span class="k d-block">Inactive</span><span class="v">{{ $inactive }}</span></span>
            </button>
        @endif
    </div>

    <div class="cx-panel">
        <div class="cx-toolbar">
            <div class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
                <div class="cx-search">
                    <i class="bi bi-search"></i>
                    <input type="search" class="form-control form-control-sm" placeholder="Search name, SKU or category…" data-cx-search="#productsTable" autocomplete="off">
                </div>
                <div class="cx-seg" data-cx-filter="#productsTable">
                    <button type="button" class="active" data-filter="all">All</button>
                    <button type="button" data-filter="paid">Paid</button>
                    <button type="button" data-filter="free">Free</button>
                    <button type="button" data-filter="inactive">Inactive<span class="n">{{ $inactive }}</span></button>
                    @if ($finance)
                        <button type="button" data-filter="nogst">GST not set<span class="n">{{ $noGst }}</span></button>
                    @endif
                </div>
            </div>
            <span class="cx-count" data-cx-count="#productsTable"></span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover cx-table" id="productsTable" data-sortable>
                <thead>
                    <tr>
                        <th class="ps-cx" data-sort-key="text">Product</th>
                        <th data-sort-key="text">Category</th>
                        <th class="text-end" data-sort-key="number">Price</th>
                        @if ($finance)
                            <th class="text-end" data-sort-key="number">GST</th>
                        @endif
                        @if ($canEdit)
                            <th class="pe-cx" style="width: 1%;" aria-label="Actions"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        @php
                            $isFree = (bool) $product->category?->is_free;
                            $tags = [$isFree ? 'free' : 'paid'];
                            if (! $product->is_active) $tags[] = 'inactive';
                            if ($product->gst_pct === null) $tags[] = 'nogst';
                        @endphp
                        <tr data-search="{{ strtolower($product->name.' '.$product->sku.' '.$product->category?->name) }}" data-tags="{{ implode(' ', $tags) }}">
                            <td class="ps-cx" data-sort-value="{{ strtolower($product->name) }}" style="min-width: 220px;">
                                <div class="cx-name">{{ $product->name }}
                                    @unless ($product->is_active)<span class="cx-pill muted ms-1 align-middle" title="Hidden: it cannot be added to new plans">Inactive</span>@endunless
                                </div>
                                <div class="d-flex align-items-baseline gap-2 mt-1">
                                    <span class="cx-mono flex-shrink-0">{{ $product->sku }}</span>
                                    @if ($product->description)
                                        <span class="cx-sub cx-clamp" title="{{ \App\Support\RichText::snippet($product->description, 240) }}">{{ \App\Support\RichText::snippet($product->description, 120) }}</span>
                                    @endif
                                </div>
                            </td>
                            <td data-sort-value="{{ strtolower($product->category?->name) }}">
                                <span class="cx-pill {{ $isFree ? 'free' : 'paid' }}">{{ $product->category?->name }}</span>
                                @if ($product->benefit_group || $product->usageLimitLabel())
                                    <div class="cx-sub mt-1 text-nowrap">{{ $product->benefit_group ?? 'General benefit' }} · {{ $product->usageLimitLabel() ?? 'Unlimited use' }}</div>
                                @endif
                            </td>
                            <td class="cx-num" data-sort-value="{{ $product->sell_price }}">
                                @if ((float) $product->sell_price === 0.0)
                                    <span class="text-success fw-semibold">Free</span>
                                @else
                                    <span class="fw-semibold">₹{{ number_format($product->sell_price, 2) }}</span>
                                @endif
                                @if ($finance && (float) $product->cost_price > 0)
                                    <div class="cx-sub">cost ₹{{ number_format($product->cost_price, 2) }}</div>
                                @endif
                            </td>
                            @if ($finance)
                                <td class="cx-num" data-sort-value="{{ $product->gst_pct ?? -1 }}">
                                    @if ($product->gst_pct === null)
                                        <span class="cx-pill warn" title="Counted as 0% until set. Edit the product to set it."><i class="bi bi-exclamation-circle"></i>Not set</span>
                                    @elseif ((float) $product->gst_pct === 0.0)
                                        <span class="cx-pill muted">0% exempt</span>
                                    @else
                                        <span class="cx-pill paid">{{ $rate($product->gst_pct) }}%</span>
                                    @endif
                                </td>
                            @endif
                            @if ($canEdit)
                                <td class="pe-cx text-end">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="cx-icon-btn" title="Edit {{ $product->name }}" aria-label="Edit {{ $product->name }}"><i class="bi bi-pencil"></i></a>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($products->isEmpty())
            <div class="cx-empty"><i class="bi bi-box-seam"></i>No products yet. Add one, or bulk upload them from Excel.</div>
        @else
            <div class="cx-empty d-none" data-cx-empty="#productsTable"><i class="bi bi-search"></i>No products match.</div>
            <div class="cx-pager" data-cx-pager="#productsTable"></div>
        @endif
    </div>
@endsection
