@extends('cb.layouts.app')

@section('styles')
<style>
    #cb-dashboard {
        --ink: #0f2a52;
        --muted: #586a81;
        --surface: #fff;
        --edge: rgba(15,42,82,.08);
        --tint: #f1f6fc;
        --lift: 0 8px 22px rgba(15,42,82,.08);
        container-type: inline-size;
    }
    :is([data-theme="dark"], [data-bs-theme="dark"]) #cb-dashboard {
        --ink: #eef5ff;
        --muted: #b1bfd2;
        --surface: var(--bs-tertiary-bg, #1c293c);
        --edge: rgba(191,211,243,.16);
        --tint: #1c304a;
        --lift: 0 8px 22px rgba(0,0,0,.2);
    }
    #cb-dashboard .cb-hero {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 20px;
        padding: 24px clamp(20px, 3vw, 34px);
        border-radius: 14px;
        background: linear-gradient(135deg, #0f2a52 0%, #1d4e89 100%);
        color: #fff;
    }
    #cb-dashboard .cb-hero::after {
        content: "";
        position: absolute;
        z-index: -1;
        right: -55px;
        top: -145px;
        width: 330px;
        height: 330px;
        border-radius: 50%;
        border: 1px solid #ffffff20;
        box-shadow: 0 0 0 38px #ffffff08, 0 0 0 76px #ffffff06;
    }
    #cb-dashboard .cb-tag, #cb-dashboard .cb-open {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 99px;
        font-weight: 600;
    }
    #cb-dashboard .cb-tag {
        padding: 4px 11px;
        font-size: .72rem;
        background: #ffffff14;
        border: 1px solid #ffffff30;
    }
    #cb-dashboard .cb-hero h1 {
        color: #fff !important;
        font-size: clamp(1.45rem, 3cqi, 1.9rem);
        letter-spacing: -.035em;
        font-weight: 750;
        margin: 10px 0 5px;
    }
    #cb-dashboard .cb-hero p { color: #e1edff; font-size: .875rem; margin: 0; }
    #cb-dashboard .cb-open {
        flex: none;
        padding: 11px 18px;
        background: #fff;
        color: #0f2a52;
        font-size: .865rem;
        text-decoration: none;
        box-shadow: 0 4px 12px #071f4133;
    }
    #cb-dashboard .cb-open:hover { background: #eff6ff; }
    #cb-dashboard a:focus-visible { outline: 3px solid #60a5fa; outline-offset: 3px; }
    #cb-dashboard .cb-panel {
        color: var(--ink);
        background: var(--surface);
        border: 1px solid var(--edge);
        border-radius: 14px;
        box-shadow: 0 3px 12px rgba(15,42,82,.045);
        transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }
    #cb-dashboard .cb-stats, #cb-dashboard .cb-actions {
        display: grid;
        gap: 16px;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        margin-top: 18px;
    }
    #cb-dashboard .cb-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top: 0; }
    #cb-dashboard .cb-metric, #cb-dashboard .cb-action {
        display: flex;
        align-items: center;
        gap: 14px;
        --accent: #2563eb;
        --soft: #eff6ff;
    }
    #cb-dashboard .cb-metric {
        position: relative;
        justify-content: space-between;
        padding: 20px 20px 20px 24px;
    }
    #cb-dashboard .cb-metric::before {
        content: "";
        position: absolute;
        inset: 18px auto 18px 0;
        width: 4px;
        border-radius: 0 4px 4px 0;
        background: var(--accent);
    }
    #cb-dashboard .cb-active, #cb-dashboard .cb-action:last-child { --accent: #059669; --soft: #ecfdf5; }
    #cb-dashboard .cb-inactive { --accent: #d97706; --soft: #fffbeb; }
    #cb-dashboard .cb-icon {
        display: grid;
        flex: none;
        place-items: center;
        width: 46px;
        height: 46px;
        border-radius: 12px;
        font-size: 1.3rem;
        color: var(--accent);
        background: var(--soft);
    }
    :is([data-theme="dark"], [data-bs-theme="dark"]) #cb-dashboard .cb-icon {
        background: color-mix(in srgb, var(--accent) 20%, var(--surface));
        color: color-mix(in srgb, var(--accent) 56%, white);
    }
    #cb-dashboard .cb-kicker {
        font-size: .7rem;
        color: var(--muted);
        font-weight: 700;
        letter-spacing: .075em;
        text-transform: uppercase;
    }
    #cb-dashboard .cb-number { font-size: 2rem; font-weight: 800; line-height: 1.15; margin: 6px 0 3px; font-variant-numeric: tabular-nums; }
    #cb-dashboard .cb-note { color: var(--muted); font-size: .8rem; }
    #cb-dashboard .cb-label { margin: 24px 0 12px; font-size: 1.05rem; font-weight: 700; color: var(--ink); }
    #cb-dashboard .cb-action { padding: 17px 19px; text-decoration: none; }
    #cb-dashboard .cb-action strong { display: block; font-size: .95rem; }
    #cb-dashboard .cb-action .bi-arrow-right { margin-left: auto; color: var(--muted); }
    #cb-dashboard .cb-action:hover { border-color: color-mix(in srgb, var(--accent) 45%, var(--edge)); box-shadow: var(--lift); }
    #cb-dashboard .cb-metric:hover { transform: translateY(-2px); box-shadow: var(--lift); }
    #cb-dashboard .cb-flow {
        display: flex;
        align-items: center;
        justify-content: space-evenly;
        gap: 12px;
        margin: 16px 0 0;
        padding: 14px 18px;
        border-radius: 12px;
        background: var(--tint);
        color: var(--ink);
        list-style: none;
        font-size: .8rem;
        font-weight: 600;
    }
    #cb-dashboard .cb-flow li { display: flex; align-items: center; gap: 9px; }
    #cb-dashboard .cb-step {
        display: grid;
        place-items: center;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: var(--surface);
        border: 1px solid var(--edge);
    }
    #cb-dashboard .cb-flow i { color: var(--muted); margin-right: 2vw; }
    #cb-dashboard .cb-recent { --bs-table-bg: transparent; --bs-table-border-color: var(--edge); }
    #cb-dashboard .cb-recent :is(th, td) { padding: 12px 16px; }
    #cb-dashboard .cb-recent th { font-size: .78rem; font-weight: 600; white-space: nowrap; background: var(--tint); }
    #cb-dashboard .cb-recent tbody tr:last-child td { border-bottom: 0; }
    @container (max-width: 800px) {
        #cb-dashboard .cb-metric { padding: 16px; gap: 6px; }
        #cb-dashboard .cb-icon { width: 36px; height: 36px; font-size: 1.1rem; }
        #cb-dashboard .cb-flow i { margin-right: 0; }
    }
    @container (max-width: 680px) {
        #cb-dashboard .cb-hero, #cb-dashboard .cb-flow { flex-direction: column; align-items: flex-start; }
        #cb-dashboard .cb-stats, #cb-dashboard .cb-actions { grid-template-columns: 1fr; gap: 10px; }
        #cb-dashboard .cb-metric { padding: 14px 20px; }
        #cb-dashboard .cb-flow i { display: none; }
    }
    @media (prefers-reduced-motion: reduce) {
        #cb-dashboard .cb-panel { transition: none; }
        #cb-dashboard .cb-metric:hover { transform: none; }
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
<section class="section" id="cb-dashboard">
    <header class="cb-hero">
        <div>
            <span class="cb-tag"><i class="bi bi-receipt" aria-hidden="true"></i>Client Billing Module</span>
            <h1>Billing &amp; Letterpads Hub</h1>
            <p>Create branded contractor letterheads, generate client bills, and manage records in one place.</p>
        </div>
        <a class="cb-open" href="{{ route('cb.letterpads.index') }}">
            Open Letterpads <i class="bi bi-arrow-right" aria-hidden="true"></i>
        </a>
    </header>

    <div class="cb-stats" aria-label="Letterpads overview">
        @foreach($metrics as $label => $count)
            <div class="cb-panel cb-metric cb-{{ strtolower($label) }}">
                <div>
                    <div class="cb-kicker">{{ $label }} Letterpads</div>
                    <div class="cb-number">{{ number_format($count) }}</div>
                    <div class="cb-note">{{ ['Total' => 'All saved letterpads', 'Active' => 'Ready for billing', 'Inactive' => 'Unavailable for new bills'][$label] }}</div>
                </div>
                <i class="cb-icon bi bi-{{ $icons[$label] }}" aria-hidden="true"></i>
            </div>
        @endforeach
    </div>

    <h2 class="cb-label">Quick Actions</h2>
    <div class="cb-actions">
        @foreach([
            ['file-earmark-text', 'Manage Letterpads', 'Add, edit, or preview contractor letterheads'],
            ['file-earmark-plus', 'Create New Bill', 'Select a project & letterpad to build a bill'],
        ] as [$icon, $label, $description])
            <a class="cb-panel cb-action" href="{{ route('cb.letterpads.index') }}">
                <i class="cb-icon bi bi-{{ $icon }}" aria-hidden="true"></i>
                <span>
                    <strong>{{ $label }}</strong>
                    <span class="cb-note">{{ $description }}</span>
                </span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </a>
        @endforeach
    </div>

    <ol class="cb-flow" aria-label="Billing workflow">
        @foreach(['Add Letterpad', 'Select Project & Create Bill', 'View / Download in Projects'] as $step)
            <li>
                @unless($loop->first)
                    <i class="bi bi-arrow-right" aria-hidden="true"></i>
                @endunless
                <span class="cb-step" aria-hidden="true">{{ $loop->iteration }}</span>{{ $step }}
            </li>
        @endforeach
    </ol>

    <h2 class="cb-label">Recent Bills</h2>
    <div class="cb-panel overflow-hidden">
        @if($recentBills->isEmpty())
            <p class="text-center text-body-secondary small p-4 mb-0">No bills yet. Your recent bills will appear here.</p>
        @else
            <div class="table-responsive">
                <table class="table cb-recent align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Bill No.</th><th>Project</th><th>Last updated</th><th>Status</th><th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentBills as $bill)
                            <tr>
                                <td class="fw-semibold text-nowrap">
                                    @if($bill->status === 'draft')
                                        <a class="link-body-emphasis" href="{{ route('cb.bills.edit', $bill->id) }}">{{ $bill->bill_no ?? '#'.$bill->id }}</a>
                                    @else
                                        {{ $bill->bill_no ?? '#'.$bill->id }}
                                    @endif
                                </td>
                                <td>{{ $bill->project->project_name }}</td>
                                <td class="text-nowrap text-body-secondary">{{ $bill->updated_at?->format('d M Y') ?? '-' }}</td>
                                <td><span class="badge rounded-pill bg-body-secondary text-body">{{ ucfirst($bill->status) }}</span></td>
                                <td class="text-end text-nowrap fw-semibold">{{ $bill->total_amount === null ? '-' : '₹'.number_format($bill->total_amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
