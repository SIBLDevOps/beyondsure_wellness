{{-- Shared look for the catalog pages (Categories, Products, Plans): page header, stat tiles, toolbar, tables. --}}
@once
<style>
    .cx-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem; }
    .cx-head h2 { font-size: 1.35rem; font-weight: 700; margin: 0 0 .2rem; letter-spacing: -.01em; }
    .cx-head p { color: var(--bs-secondary-color); font-size: .85rem; margin: 0; max-width: 640px; }
    .cx-head .cx-actions { display: flex; gap: .5rem; flex-wrap: wrap; }

    .cx-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .75rem; margin-bottom: 1.25rem; }
    @media (max-width: 991.98px) { .cx-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .cx-stat { display: flex; align-items: center; gap: .8rem; background: #fff; border: 1px solid var(--bs-border-color); border-radius: .9rem; padding: .85rem 1rem; text-align: left; width: 100%; transition: border-color .15s, box-shadow .15s; }
    button.cx-stat:hover { border-color: rgba(79, 70, 229, .35); box-shadow: 0 4px 14px rgba(15, 23, 42, .06); }
    button.cx-stat.active { border-color: var(--bs-primary); box-shadow: 0 0 0 3px rgba(79, 70, 229, .12); }
    .cx-stat .ic { width: 38px; height: 38px; border-radius: .65rem; display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }
    .cx-stat > span:last-child { min-width: 0; }
    .cx-stat .k { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: .7rem; text-transform: uppercase; letter-spacing: .06em; color: var(--bs-secondary-color); font-weight: 600; }
    .cx-stat .v { font-size: 1.45rem; font-weight: 700; line-height: 1.15; font-variant-numeric: tabular-nums; color: var(--bs-body-color); }
    @media (max-width: 575.98px), (min-width: 992px) and (max-width: 1279.98px) { .cx-stat .ic { display: none; } }
    .cx-stat.warn { border-color: var(--bs-warning-border-subtle); background: var(--bs-warning-bg-subtle); }
    .ic-indigo { background: #eef2ff; color: #4f46e5; } .ic-green { background: #ecfdf5; color: #059669; }
    .ic-amber { background: #fffbeb; color: #b45309; } .ic-slate { background: #f1f5f9; color: #475569; }
    .ic-sky { background: #f0f9ff; color: #0284c7; } .ic-violet { background: #f5f3ff; color: #6d28d9; }

    .cx-panel { position: relative; background: #fff; border: 1px solid var(--bs-border-color); border-radius: 1rem; overflow: hidden; }
    .cx-toolbar { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; padding: .85rem 1rem; border-bottom: 1px solid var(--bs-border-color); }
    .cx-search { position: relative; flex: 1 1 260px; max-width: 340px; }
    .cx-search i { position: absolute; left: .75rem; top: 50%; transform: translateY(-50%); color: var(--bs-secondary-color); font-size: .85rem; }
    .cx-search input { padding-left: 2.1rem; border-radius: .6rem; font-size: .85rem; }
    .cx-seg { display: inline-flex; background: #f1f5f9; border-radius: .65rem; padding: .2rem; gap: .15rem; flex-wrap: wrap; }
    .cx-seg button { border: 0; background: transparent; font-size: .78rem; font-weight: 500; color: #475569; padding: .3rem .7rem; border-radius: .5rem; white-space: nowrap; }
    .cx-seg button:hover { color: var(--bs-body-color); }
    .cx-seg button.active { background: #fff; color: var(--bs-primary); box-shadow: 0 1px 2px rgba(15, 23, 42, .1); }
    .cx-seg .n { font-variant-numeric: tabular-nums; opacity: .65; margin-left: .2rem; }
    .cx-count { font-size: .78rem; color: var(--bs-secondary-color); white-space: nowrap; }

    .cx-table { margin: 0; font-size: .85rem; }
    .cx-table thead th { background: #f8fafc; color: #64748b; font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; font-weight: 600; white-space: nowrap; padding: .65rem .75rem; border-bottom: 1px solid var(--bs-border-color); vertical-align: middle; }
    .cx-table thead th[data-sort-key] { cursor: pointer; user-select: none; }
    .cx-table thead th[data-sort-key]:hover { color: var(--bs-primary); }
    .cx-table thead .sort-icon { font-size: .65rem; margin-left: .15rem; }
    .cx-table tbody td { padding: .7rem .75rem; vertical-align: middle; border-color: #f1f5f9; }
    .cx-table tbody tr:last-child td { border-bottom: 0; }
    .cx-table .ps-cx { padding-left: 1.1rem !important; } .cx-table .pe-cx { padding-right: 1.1rem !important; }
    .cx-num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .cx-name { font-weight: 600; color: var(--bs-body-color); line-height: 1.3; }
    .cx-sub { font-size: .72rem; color: var(--bs-secondary-color); line-height: 1.35; }
    .cx-clamp { display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden; }
    .cx-mono {font-family: var(--bs-font-monospace); font-size: .72rem; color: #64748b; }

    .cx-pill { display: inline-flex; align-items: center; gap: .3rem; font-size: .72rem; font-weight: 600; padding: .2rem .55rem; border-radius: 99px; white-space: nowrap; line-height: 1.3; }
    .cx-pill.paid { background: #eef2ff; color: #4338ca; } .cx-pill.free { background: #ecfdf5; color: #047857; }
    .cx-pill.warn { background: #fffbeb; color: #b45309; } .cx-pill.muted { background: #f1f5f9; color: #64748b; }
    .cx-status { display: inline-flex; align-items: center; gap: .4rem; font-size: .78rem; font-weight: 500; white-space: nowrap; }
    .cx-status::before { content: ""; width: .45rem; height: .45rem; border-radius: 50%; background: #10b981; box-shadow: 0 0 0 3px #d1fae5; }
    .cx-status.off { color: var(--bs-secondary-color); } .cx-status.off::before { background: #94a3b8; box-shadow: 0 0 0 3px #f1f5f9; }

    .cx-icon-btn { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: .55rem; border: 1px solid var(--bs-border-color); background: #fff; color: #475569; font-size: .85rem; transition: all .15s; padding: 0; }
    .cx-icon-btn:hover { border-color: var(--bs-primary); color: var(--bs-primary); background: #eef2ff; }
    .cx-icon-btn.danger:hover { border-color: var(--bs-danger); color: var(--bs-danger); background: #fff1f2; }
    .cx-icon-btn:disabled { opacity: .35; pointer-events: none; }

    .cx-pager { display: flex; align-items: center; justify-content: space-between; gap: .75rem; flex-wrap: wrap; padding: .75rem 1rem; border-top: 1px solid var(--bs-border-color); }
    .cx-pager .form-select { width: auto; padding-top: .2rem; padding-bottom: .2rem; font-size: .78rem; border-radius: .5rem; }
    .cx-page { min-width: 32px; height: 32px; padding: 0 .55rem; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--bs-border-color); background: #fff; border-radius: .55rem; font-size: .8rem; font-weight: 500; color: #475569; font-variant-numeric: tabular-nums; }
    button.cx-page:hover:not(:disabled) { border-color: var(--bs-primary); color: var(--bs-primary); }
    .cx-page.active { background: var(--bs-primary); border-color: var(--bs-primary); color: #fff; }
    .cx-page:disabled { opacity: .4; }
    .cx-page.gap { border-color: transparent; background: transparent; }
    .cx-pager.standalone { border: 1px solid var(--bs-border-color); border-radius: 1rem; background: #fff; margin-top: 1rem; }

    .cx-empty { text-align: center; padding: 3rem 1rem; color: var(--bs-secondary-color); }
    .cx-empty i { font-size: 1.8rem; display: block; margin-bottom: .35rem; opacity: .6; }
</style>
<script>
    // Search box + segmented filter for a .cx-panel table or card grid.
    // <input data-cx-search="#target">, <div class="cx-seg" data-cx-filter="#target"><button data-filter="key">,
    // rows/cards carry data-search="…" and data-tags="key1 key2". Optional [data-cx-count="#target"] shows "n of m",
    // and [data-cx-pager="#target"] holds the page buttons (on the target: data-cx-page-size, default 25, and
    // data-cx-sizes, the "rows per page" choices, default 10,25,50,100).
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-cx-search], [data-cx-filter]').forEach(function (el) {
            const sel = el.dataset.cxSearch || el.dataset.cxFilter;
            const target = document.querySelector(sel);
            if (!target || target.dataset.cxBound) return;
            target.dataset.cxBound = '1';

            const search = document.querySelector('[data-cx-search="' + sel + '"]');
            const seg = document.querySelector('[data-cx-filter="' + sel + '"]');
            const count = document.querySelector('[data-cx-count="' + sel + '"]');
            const empty = document.querySelector('[data-cx-empty="' + sel + '"]');
            const pager = document.querySelector('[data-cx-pager="' + sel + '"]');
            const total = target.querySelectorAll('[data-search]').length;
            const sizes = (target.dataset.cxSizes || '10,25,50,100').split(',').map(Number);
            let filter = 'all', page = 1, size = parseInt(target.dataset.cxPageSize || '25', 10);

            function matches(it, q) {
                return (!q || it.dataset.search.includes(q)) && (filter === 'all' || (' ' + it.dataset.tags + ' ').includes(' ' + filter + ' '));
            }

            // Pages are counted per list (a card grid and a table in the same target page together), in the order the
            // rows are in now, so a sorted table pages through its sorted order.
            function apply() {
                const q = (search?.value || '').trim().toLowerCase();
                const groups = new Map();
                target.querySelectorAll('[data-search]').forEach(function (it) {
                    if (!groups.has(it.parentElement)) groups.set(it.parentElement, []);
                    groups.get(it.parentElement).push(it);
                });

                let found = 0;
                groups.forEach(function (list) {
                    const hits = list.filter(it => matches(it, q));
                    found = Math.max(found, hits.length);
                });
                const pages = Math.max(1, Math.ceil(found / size));
                page = Math.min(Math.max(1, page), pages);
                const from = (page - 1) * size, to = from + size;

                groups.forEach(function (list) {
                    let i = 0;
                    list.forEach(function (it) {
                        const show = matches(it, q) && i >= from && i < to;
                        if (matches(it, q)) i++;
                        it.classList.toggle('d-none', !show);
                    });
                });

                if (count) count.textContent = found === total ? total + ' total' : found + ' of ' + total + ' match';
                empty?.classList.toggle('d-none', found > 0);
                renderPager(found, pages, from, Math.min(to, found));
            }

            function renderPager(found, pages, from, to) {
                if (!pager) return;
                pager.classList.toggle('d-none', found <= sizes[0]);
                if (found <= sizes[0]) return;

                // Page buttons: first, last, and two either side of the current page, with gaps as "…".
                const nums = [];
                for (let p = 1; p <= pages; p++) {
                    if (p === 1 || p === pages || Math.abs(p - page) <= 1) nums.push(p);
                    else if (nums[nums.length - 1] !== '…') nums.push('…');
                }
                const btn = (label, p, opts = {}) => '<button type="button" class="cx-page' + (opts.active ? ' active' : '') + '" data-page="' + p + '"'
                    + (opts.disabled ? ' disabled' : '') + (opts.aria ? ' aria-label="' + opts.aria + '"' : '') + (opts.active ? ' aria-current="page"' : '') + '>' + label + '</button>';

                pager.innerHTML =
                    '<div class="cx-sub">Showing <b>' + (from + 1) + '–' + to + '</b> of <b>' + found + '</b></div>'
                    + '<div class="d-flex align-items-center gap-3 flex-wrap">'
                    + '<label class="cx-sub d-flex align-items-center gap-2 mb-0">Rows per page <select class="form-select form-select-sm" data-size>'
                    + sizes.map(s => '<option value="' + s + '"' + (s === size ? ' selected' : '') + '>' + s + '</option>').join('') + '</select></label>'
                    + '<nav class="d-flex gap-1" aria-label="Pages">'
                    + btn('<i class="bi bi-chevron-left"></i>', page - 1, {disabled: page === 1, aria: 'Previous page'})
                    + nums.map(n => n === '…' ? '<span class="cx-page gap">…</span>' : btn(n, n, {active: n === page})).join('')
                    + btn('<i class="bi bi-chevron-right"></i>', page + 1, {disabled: page === pages, aria: 'Next page'})
                    + '</nav></div>';
            }

            pager?.addEventListener('click', function (e) {
                const b = e.target.closest('button[data-page]');
                if (!b || b.disabled) return;
                page = parseInt(b.dataset.page, 10);
                apply();
                target.closest('.cx-panel, .tab-content')?.scrollIntoView({block: 'start', behavior: 'smooth'});
            });
            pager?.addEventListener('change', function (e) {
                if (!e.target.matches('[data-size]')) return;
                size = parseInt(e.target.value, 10);
                page = 1;
                apply();
            });

            // A column sort (admin.js) reorders the rows: show page 1 of the new order.
            target.querySelectorAll('th[data-sort-key]').forEach(th => th.addEventListener('click', () => setTimeout(() => { page = 1; apply(); })));

            function setFilter(key) {
                filter = key;
                page = 1;
                document.querySelectorAll('[data-cx-filter="' + sel + '"] button, [data-cx-stat="' + sel + '"]').forEach(function (b) {
                    b.classList.toggle('active', b.dataset.filter === key);
                });
                apply();
            }

            search?.addEventListener('input', () => { page = 1; apply(); });
            seg?.querySelectorAll('button').forEach(b => b.addEventListener('click', () => setFilter(b.dataset.filter)));
            document.querySelectorAll('[data-cx-stat="' + sel + '"]').forEach(b => b.addEventListener('click', () => setFilter(filter === b.dataset.filter ? 'all' : b.dataset.filter)));

            const initial = new URLSearchParams(location.search).get('q');
            if (initial && search) search.value = initial;
            apply();
        });
    });
</script>
@endonce
