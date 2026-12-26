@extends('cb.layouts.app')

@section('styles')
<style>
    #cb-dashboard {
        --ink: #0f2a52;
        --muted: #596b80;
        --surface: #fff;
        --edge: #e5e7eb;
        --tint: #f3f6fa;
        --pill: #eaf1fb;
        --draft: #864b08;
        --draft-bg: #fff4dc;
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow-x: hidden;
        container-type: inline-size;
    }
    [data-theme="dark"] #cb-dashboard {
        --ink: #e8f1ff;
        --muted: #b6c5da;
        --surface: #1b2838;
        --edge: #344459;
        --tint: #223449;
        --pill: #2c4564;
        --draft: #ffd58b;
        --draft-bg: #493719;
    }
    #cb-dashboard .cb-hero {
        background: linear-gradient(110deg, #0f2a52, #193e70);
        border-radius: 12px;
        color: #fff;
    }
    #cb-dashboard .cb-hero h1 { color: #fff; font-size: 1.25rem; font-weight: 700; margin: 0; }
    #cb-dashboard .cb-hero p { color: #dce9fb; font-size: .85rem; margin: .2rem 0 0; }
    #cb-dashboard .cb-panel {
        background: var(--surface);
        color: var(--ink);
        border: 1px solid var(--edge);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(15,42,82,.06);
    }
    #cb-dashboard .row > * { min-width: 0; }
    #cb-dashboard .cb-metric, #cb-dashboard .cb-action {
        --accent: #2563eb;
        display: flex;
        align-items: center;
        gap: .85rem;
        padding: .9rem 1.1rem;
        height: 100%;
    }
    #cb-dashboard .cb-metric { justify-content: space-between; border-left: 4px solid var(--accent); }
    #cb-dashboard .cb-active { --accent: #16a34a; }
    #cb-dashboard .cb-inactive { --accent: #d97706; }
    #cb-dashboard .cb-icon {
        display: grid;
        place-items: center;
        flex: 0 0 2.35rem;
        height: 2.35rem;
        border-radius: 10px;
        font-size: 1.12rem;
        color: var(--accent);
        background: color-mix(in srgb, var(--accent) 10%, var(--surface));
    }
    [data-theme="dark"] #cb-dashboard .cb-icon { color: color-mix(in srgb, var(--accent) 55%, white); }
    #cb-dashboard .cb-kicker { color: var(--muted); font-size: .82rem; font-weight: 600; }
    #cb-dashboard .cb-number { font-size: 1.65rem; font-weight: 700; line-height: 1.15; margin-top: .25rem; }
    #cb-dashboard .cb-label { color: var(--ink); font-size: 1rem; font-weight: 700; }
    #cb-dashboard .cb-action { text-decoration: none; }
    #cb-dashboard .cb-action:hover { border-color: #86a6cf; background: var(--tint); }
    #cb-dashboard .cb-action strong { display: block; font-size: .91rem; }
    #cb-dashboard .cb-note, #cb-dashboard .cb-action .bi-arrow-right { color: var(--muted); font-size: .8rem; }
    #cb-dashboard .cb-action .bi-arrow-right { margin-left: auto; }
    #cb-dashboard a:focus-visible { outline: 3px solid #60a5fa; outline-offset: 2px; }
    #cb-dashboard .cb-flow {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .35rem .75rem;
        color: var(--muted);
        font-size: .76rem;
        list-style: none;
        margin: 0;
        padding: 0;
    }
    #cb-dashboard .cb-flow li { display: flex; align-items: center; gap: .4rem; }
    #cb-dashboard .cb-step { font-weight: 700; }
    #cb-dashboard .cb-recent {
        --bs-table-bg: transparent;
        --bs-table-color: var(--ink);
        --bs-table-border-color: var(--edge);
        --bs-table-hover-bg: var(--tint);
        --bs-table-hover-color: var(--ink);
    }
    #cb-dashboard .cb-recent :is(th, td) { padding: .65rem 1rem; }
    #cb-dashboard .cb-recent th {
        background: var(--tint);
        color: var(--muted);
        font-size: .71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .045em;
        white-space: nowrap;
    }
    #cb-dashboard .cb-recent tbody tr:last-child td { border-bottom: 0; }
    #cb-dashboard .cb-recent td:nth-last-child(2), #cb-dashboard .cb-number { font-variant-numeric: tabular-nums; }
    #cb-dashboard .cb-bill, #cb-dashboard .cb-status {
        display: inline-block;
        padding: .25rem .65rem;
        border-radius: 99px;
        font-size: .78rem;
        font-weight: 600;
        background: var(--tint);
        color: var(--muted);
    }
    #cb-dashboard .cb-bill { background: var(--pill); color: var(--ink); font-weight: 700; text-decoration: none; }
    #cb-dashboard .cb-view { border: 1px solid var(--ink); color: var(--ink); }
    #cb-dashboard .cb-view:hover, #cb-dashboard a.cb-bill:hover { background: #0f2a52; color: white; }
    #cb-dashboard .cb-filters { flex: 0 1 23rem; min-width: 0; }
    #cb-dashboard .cb-filters input { min-width: 0; }
    #cb-dashboard .cb-filters select { width: auto; max-width: 44%; }
    #cb-dashboard :is(.cb-view, .cb-delete) {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        padding: 0;
        border-radius: 50%;
        font-size: 1rem;
        line-height: 1;
    }
    #cb-dashboard .cb-draft { color: var(--draft); background: var(--draft-bg); }
    @container (max-width: 730px) {
        #cb-dashboard .cb-metric, #cb-dashboard .cb-action { padding: .8rem; gap: .5rem; }
        #cb-dashboard .cb-metric .cb-icon, #cb-dashboard .cb-note { display: none; }
    }
    @container (max-width: 520px) {
        #cb-dashboard .row > * { width: 100%; }
        #cb-dashboard .cb-metric > div { display: flex; align-items: center; justify-content: space-between; width: 100%; }
        #cb-dashboard .cb-number { margin: 0; font-size: 1.35rem; }
        #cb-dashboard .cb-flow { display: none; }
    }
</style>
@endsection

@section('content')
@php
    $recentBills = \App\Models\CbBill::where('company_id', auth()->user()->company_id)
        ->withWhereHas('project', fn ($query) => $query->where('company_id', auth()->user()->company_id)
            ->select('id', 'project_name'))
        ->latest('updated_at')->orderByDesc('id')->limit(5)
        ->get(['id', 'project_id', 'bill_no', 'status', 'total_amount', 'updated_at']);

    $icons = ['Total' => 'files', 'Active' => 'check-circle', 'Inactive' => 'pause-circle'];
@endphp
<section class="section container-fluid px-3 px-md-4 pb-3" id="cb-dashboard">
    <header class="cb-hero d-flex align-items-center gap-3 py-3 px-4 mb-3">
        <i class="bi bi-receipt fs-3" aria-hidden="true"></i>
        <div>
            <h1>Billing &amp; Letterpads Hub</h1>
            <p>Manage letterpads, create client bills and review recent activity.</p>
        </div>
    </header>

    <div class="row g-3" aria-label="Letterpads overview">
        @foreach($metrics as $label => $count)
            <div class="col-sm-4">
                <div class="cb-panel cb-metric cb-{{ strtolower($label) }}">
                    <div>
                        <div class="cb-kicker">{{ $label }} Letterpads</div>
                        <div class="cb-number">{{ number_format($count) }}</div>
                    </div>
                    <i class="cb-icon bi bi-{{ $icons[$label] }}" aria-hidden="true"></i>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 mb-2">
        <h2 class="cb-label mb-0">Quick Actions</h2>
        <ol class="cb-flow" aria-label="Billing workflow">
            @foreach(['Choose letterpad', 'Create bill', 'Review in Projects'] as $step)
                <li>
                    @unless($loop->first)<i class="bi bi-arrow-right" aria-hidden="true"></i>@endunless
                    <span class="cb-step" aria-hidden="true">{{ $loop->iteration }}.</span>{{ $step }}
                </li>
            @endforeach
        </ol>
    </div>
    <div class="row g-3">
        @foreach([
            ['file-earmark-text', 'Manage Letterpads', 'Add, edit or preview letterheads'],
            ['file-earmark-plus', 'Create New Bill', 'Choose a project and letterpad'],
        ] as [$icon, $label, $description])
            <div class="col-sm-6">
                <a class="cb-panel cb-action" href="{{ route('cb.letterpads.index') }}">
                    <i class="cb-icon bi bi-{{ $icon }}" aria-hidden="true"></i>
                    <span>
                        <strong>{{ $label }}</strong>
                        <span class="cb-note">{{ $description }}</span>
                    </span>
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                </a>
            </div>
        @endforeach
    </div>

    <div class="cb-panel overflow-hidden mt-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3">
            <h2 class="cb-label mb-0">Recent Bills</h2>
            @if($recentBills->isNotEmpty())
                <div class="cb-filters d-flex gap-2">
                    <input type="search" class="form-control form-control-sm" id="cbSearch"
                        placeholder="Search bill no. or project..." aria-label="Search bill number or project">
                    <select id="cbStatus" class="form-select form-select-sm" aria-label="Filter bills by status">
                        <option value="">All Status</option>
                        @foreach($recentBills->pluck('status')->unique()->sort() as $status)
                            <option value="{{ $status }}">{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
        <div id="cbBillNotice" role="status" class="alert mx-3 py-2 small" hidden></div>
        @if($recentBills->isEmpty())
            <p class="text-center text-body-secondary small p-4 mb-0">No bills yet. Your recent bills will appear here.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover cb-recent align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Bill No.</th><th>Project</th><th>Last updated</th><th>Status</th><th class="text-end">Amount</th><th class="text-end">ACTION</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBills as $bill)
                            <tr data-status="{{ $bill->status }}">
                                <td class="fw-semibold text-nowrap">
                                    @php($billUrl = route('cb.bills.edit', $bill->id))
                                    <a class="cb-bill" href="{{ $billUrl }}">{{ $bill->bill_no ?? '#'.$bill->id }}</a>
                                </td>
                                <td>{{ $bill->project->project_name }}</td>
                                <td class="text-nowrap text-body-secondary">{{ $bill->updated_at?->format('d M Y') ?? '-' }}</td>
                                <td><span class="cb-status {{ $bill->status === 'draft' ? 'cb-draft' : '' }}">{{ ucfirst($bill->status) }}</span></td>
                                <td class="text-end text-nowrap fw-semibold">{{ $bill->total_amount === null ? '-' : '₹'.number_format($bill->total_amount, 2) }}</td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex gap-2 align-middle">
                                        <a class="btn btn-sm cb-view" href="{{ $billUrl }}" title="View / Edit Bill" aria-label="View Bill">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger cb-delete"
                                            data-url="{{ route('cb.bills.destroy', $bill->id) }}" title="Delete Bill" aria-label="Delete Bill">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        <tr id="cbNoMatches" hidden>
                            <td colspan="6" class="text-center text-body-secondary py-4">No matching bills found</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection

@section('scripts')
<script>
(() => {
    const table = document.querySelector('#cb-dashboard .cb-recent');
    if (!table) return;
    const search = document.getElementById('cbSearch');
    const status = document.getElementById('cbStatus');
    const empty = document.getElementById('cbNoMatches');
    const notice = document.getElementById('cbBillNotice');

    function filterBills() {
        const term = search.value.trim().toLowerCase();
        let count = 0;
        for (const row of table.querySelectorAll('tr[data-status]')) {
            const matches = [row.cells[0], row.cells[1]].some(cell => cell.textContent.toLowerCase().includes(term));
            row.hidden = !matches || (status.value !== '' && status.value !== row.dataset.status);
            if (!row.hidden) count++;
        }
        empty.hidden = count > 0;
    }

    search.addEventListener('input', filterBills);
    status.addEventListener('change', filterBills);
    filterBills();

    table.addEventListener('click', async event => {
        const button = event.target.closest('.cb-delete');
        if (!button || button.disabled) return;
        const row = button.closest('tr');
        const number = row.querySelector('.cb-bill').textContent.trim().replace(/^#/, '');
        if (!confirm('Delete bill #' + number + '? This cannot be undone.')) return;

        button.disabled = true;
        notice.hidden = true;
        try {
            const response = await fetch(button.dataset.url, {
                method: 'DELETE',
                headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
            });
            const result = await response.json();
            if (!response.ok) throw new Error(result.message || 'Could not delete the bill.');
            row.remove();
            filterBills();
            notice.classList.remove('alert-danger');
            notice.classList.add('alert-success');
            notice.textContent = 'Bill #' + number + ' deleted.';
        } catch (error) {
            button.disabled = false;
            notice.classList.remove('alert-success');
            notice.classList.add('alert-danger');
            notice.textContent = error instanceof SyntaxError ? 'Refresh the page and try again.' : error.message;
        }
        notice.hidden = false;
    });
})();
</script>
@endsection
