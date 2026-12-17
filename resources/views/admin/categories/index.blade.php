@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    @php
        $canEdit = auth()->user()->canAccessRoute('admin.categories.edit');
        $canProducts = auth()->user()->canAccessRoute('admin.products.index');
        $free = $categories->where('is_free', true)->count();
        $empty = $categories->where('products_count', 0)->count();
        $maxCount = max(1, (int) $categories->max('products_count'));
    @endphp
    @include('admin.partials.catalog-ui')

    <div class="cx-head">
        <div>
            <h2>Categories</h2>
            <p>Groups that keep products organised when you build plans. Mark a category <strong>Free</strong> when it holds
                complimentary benefits (teleconsultation, discounts…) rather than paid goods. This is for organisation only and
                never changes cost or member income.</p>
        </div>
        @if ($canEdit)
            <div class="cx-actions">
                <a href="{{ route('admin.categories.import') }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Bulk upload</a>
                <a href="{{ route('admin.categories.create') }}" class="btn btn-success"><i class="bi bi-plus-lg me-1"></i>New category</a>
            </div>
        @endif
    </div>

    <div class="cx-stats">
        <button type="button" class="cx-stat" data-cx-stat="#categoriesTable" data-filter="all">
            <span class="ic ic-indigo"><i class="bi bi-tags"></i></span>
            <span><span class="k d-block">All categories</span><span class="v">{{ $categories->count() }}</span></span>
        </button>
        <button type="button" class="cx-stat" data-cx-stat="#categoriesTable" data-filter="paid">
            <span class="ic ic-sky"><i class="bi bi-box-seam"></i></span>
            <span><span class="k d-block">Paid products</span><span class="v">{{ $categories->count() - $free }}</span></span>
        </button>
        <button type="button" class="cx-stat" data-cx-stat="#categoriesTable" data-filter="free">
            <span class="ic ic-green"><i class="bi bi-gift"></i></span>
            <span><span class="k d-block">Free benefits</span><span class="v">{{ $free }}</span></span>
        </button>
        <button type="button" class="cx-stat {{ $empty ? 'warn' : '' }}" data-cx-stat="#categoriesTable" data-filter="empty">
            <span class="ic {{ $empty ? 'ic-amber' : 'ic-slate' }}"><i class="bi bi-inbox"></i></span>
            <span><span class="k d-block">Empty</span><span class="v">{{ $empty }}</span></span>
        </button>
    </div>

    <div class="cx-panel">
        <div class="cx-toolbar">
            <div class="d-flex align-items-center gap-2 flex-wrap flex-grow-1">
                <div class="cx-search">
                    <i class="bi bi-search"></i>
                    <input type="search" class="form-control form-control-sm" placeholder="Search categories…" data-cx-search="#categoriesTable" autocomplete="off">
                </div>
                <div class="cx-seg" data-cx-filter="#categoriesTable">
                    <button type="button" class="active" data-filter="all">All</button>
                    <button type="button" data-filter="paid">Paid</button>
                    <button type="button" data-filter="free">Free</button>
                    <button type="button" data-filter="empty">Empty<span class="n">{{ $empty }}</span></button>
                </div>
            </div>
            <span class="cx-count" data-cx-count="#categoriesTable"></span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover cx-table" id="categoriesTable" data-sortable>
                <thead>
                    <tr>
                        <th class="ps-cx" data-sort-key="text">Category</th>
                        <th data-sort-key="text">Type</th>
                        <th data-sort-key="number" style="width: 32%;">Products</th>
                        @if ($canEdit)
                            <th class="text-end pe-cx" style="width: 1%;">Actions</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        @php $n = (int) $category->products_count; @endphp
                        <tr data-search="{{ strtolower($category->name.' '.$category->slug) }}"
                            data-tags="{{ $category->is_free ? 'free' : 'paid' }} {{ $n === 0 ? 'empty' : '' }}">
                            <td class="ps-cx" data-sort-value="{{ strtolower($category->name) }}">
                                <div class="cx-name">{{ $category->name }}</div>
                                <div class="cx-mono">{{ $category->slug }}</div>
                            </td>
                            <td data-sort-value="{{ $category->is_free ? 1 : 0 }}">
                                @if ($category->is_free)
                                    <span class="cx-pill free"><i class="bi bi-gift"></i>Free benefit</span>
                                @else
                                    <span class="cx-pill paid"><i class="bi bi-box-seam"></i>Paid product</span>
                                @endif
                            </td>
                            <td data-sort-value="{{ $n }}">
                                @if ($n === 0)
                                    <span class="cx-pill warn"><i class="bi bi-inbox"></i>No products yet</span>
                                @else
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($canProducts)
                                            <a href="{{ route('admin.products.index', ['q' => $category->name]) }}" class="fw-semibold text-decoration-none text-nowrap" style="font-variant-numeric: tabular-nums; min-width: 5.5rem;" title="See these products">{{ $n }} {{ Str::plural('product', $n) }} <i class="bi bi-arrow-right-short"></i></a>
                                        @else
                                            <span class="fw-semibold text-nowrap" style="min-width: 5.5rem;">{{ $n }} {{ Str::plural('product', $n) }}</span>
                                        @endif
                                        <div class="bg-body-tertiary rounded-pill d-none d-md-block" style="height: 6px; width: 120px; flex-shrink: 0;">
                                            <div class="rounded-pill {{ $category->is_free ? 'bg-success' : 'bg-primary' }}" style="height: 6px; width: {{ max(6, round($n / $maxCount * 100)) }}%; opacity: .7;"></div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                            @if ($canEdit)
                                <td class="pe-cx">
                                    <div class="d-flex justify-content-end gap-1">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="cx-icon-btn" title="Edit {{ $category->name }}" aria-label="Edit {{ $category->name }}"><i class="bi bi-pencil"></i></a>
                                        @if ($n === 0)
                                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm({{ json_encode('Delete the category “'.$category->name.'”?') }})">
                                                @csrf @method('DELETE')
                                                <button class="cx-icon-btn danger" title="Delete this empty category" aria-label="Delete {{ $category->name }}"><i class="bi bi-trash"></i></button>
                                            </form>
                                        @else
                                            <span title="Only an empty category can be deleted"><button type="button" class="cx-icon-btn" disabled aria-label="Delete not available"><i class="bi bi-trash"></i></button></span>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($categories->isEmpty())
            <div class="cx-empty"><i class="bi bi-tags"></i>No categories yet. Create one, or bulk upload them from Excel.</div>
        @else
            <div class="cx-empty d-none" data-cx-empty="#categoriesTable"><i class="bi bi-search"></i>No categories match.</div>
            <div class="cx-pager" data-cx-pager="#categoriesTable"></div>
        @endif
    </div>
@endsection
