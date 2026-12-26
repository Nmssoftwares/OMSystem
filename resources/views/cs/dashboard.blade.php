@extends('cs.layouts.app')

@section('styles')
<style>
    .cs-dashboard {
        --cs-surface: #fff;
        --cs-border: #e5e7eb;
        --cs-heading: #0f2a52;
        --cs-muted: #58677c;
        --cs-blue: #2563eb;
        --cs-green: #16a34a;
        --cs-amber: #d97706;
        --cs-tip: #f4f8ff;
    }
    [data-theme="dark"] .cs-dashboard {
        --cs-surface: #1b2838;
        --cs-border: #344459;
        --cs-heading: #edf4ff;
        --cs-muted: #b5c3d6;
        --cs-blue: #91baff;
        --cs-green: #6ee7a0;
        --cs-amber: #fbbf59;
        --cs-tip: #1a2c44;
    }
    .cs-dashboard .cs-panel {
        color: var(--cs-heading);
        background: var(--cs-surface);
        border: 1px solid var(--cs-border);
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15,42,82,0.06);
    }
    .cs-dashboard :is(h1, h2) { color: var(--cs-heading); }
    .cs-dashboard h1 { font-size: 1.25rem; }
    .cs-dashboard h2 { font-size: 1.05rem; }
    .cs-dashboard .cs-muted { color: var(--cs-muted); }
    .cs-dashboard .cs-icon {
        display: inline-grid;
        place-items: center;
        flex: 0 0 2.75rem;
        height: 2.75rem;
        border-radius: 12px;
        font-size: 1.3rem;
        color: var(--cs-tone, var(--cs-blue));
        background: color-mix(in srgb, currentColor 11%, transparent);
    }
    .cs-dashboard .cs-count { font-size: 1.875rem; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .cs-dashboard .cs-actions a { font-size: .8125rem; padding: .5rem .8rem; border-radius: 8px; }
    .cs-dashboard .cs-outline { color: var(--cs-heading); border-color: var(--cs-heading); }
    .cs-dashboard .cs-primary, .cs-dashboard .cs-outline:hover {
        color: white; background: #0f2a52; border-color: #0f2a52;
    }
    [data-theme="dark"] .cs-dashboard .cs-primary { border-color: #5076aa; }
    .cs-dashboard .cs-primary:hover { background: #193e70; }
    .cs-dashboard .cs-link { color: var(--cs-heading); font-size: .85rem; text-decoration: none; }
    .cs-dashboard .cs-link:hover { text-decoration: underline; }
    .cs-dashboard .cs-tip { background: var(--cs-tip); }
    @media (max-width: 575.98px) {
        .cs-dashboard .cs-actions { width: 100%; }
        .cs-dashboard .cs-actions a { flex: 1; padding-inline: .3rem; }
    }
</style>
@endsection

@section('content')
<section class="section cs-dashboard">
    <header class="cs-panel p-3 p-md-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex align-items-center gap-3">
            <i class="cs-icon bi bi-gear" aria-hidden="true"></i>
            <div>
                <h1 class="fw-bold mb-1">Company Setting</h1>
                <p class="cs-muted small mb-0">Manage default categories and measurement units across your company.</p>
            </div>
        </div>
        <div class="cs-actions d-flex flex-wrap gap-2">
            <a class="btn cs-outline fw-semibold" href="{{ route('cs.categories.index') }}">Manage Categories</a>
            <a class="btn cs-primary fw-semibold" href="{{ route('cs.units.index') }}">Manage Units</a>
        </div>
    </header>

    @foreach($summary as $key => $metrics)
        <section class="mt-4" aria-labelledby="cs-{{ $key }}">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h2 id="cs-{{ $key }}" class="fw-semibold mb-0">
                    <i class="bi bi-{{ $key === 'units' ? 'rulers' : 'tags' }} me-2" aria-hidden="true"></i>{{ ucfirst($key) }}
                </h2>
                <a class="cs-link fw-semibold" href="{{ route('cs.'.$key.'.index') }}" aria-label="View all {{ $key }}">
                    View all <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
            <div class="row g-3">
                @foreach($metrics as $label => $count)
                    @php
                        $tone = ['Total' => 'blue', 'Active' => 'green', 'Inactive' => 'amber'][$label];
                        $icon = ['Total' => 'collection', 'Active' => 'check-circle', 'Inactive' => 'pause-circle'][$label];
                    @endphp
                    <div class="col-12 col-sm-4">
                        <div class="cs-panel h-100 p-3 p-md-4 d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="cs-muted small fw-semibold mb-2">{{ $label }}</div>
                                <div class="cs-count fw-bold">{{ number_format($count) }}</div>
                            </div>
                            <i class="cs-icon bi bi-{{ $icon }}" style="--cs-tone: var(--cs-{{ $tone }})" aria-hidden="true"></i>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    <aside class="cs-panel cs-tip d-flex align-items-start gap-3 mt-4 p-3 p-md-4">
        <i class="bi bi-lightbulb fs-5" aria-hidden="true"></i>
        <div>
            <h2 class="fw-semibold mb-1">Quick setup tip</h2>
            <p class="cs-muted small mb-0">Before adding a category or unit, check whether it already exists. Reusing the same names and units keeps rates consistent across project quotations and client bills.</p>
        </div>
    </aside>
</section>
@endsection
