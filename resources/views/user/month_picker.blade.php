@php
    $selected = $month->format('Y-m');
    $current = array_key_first($months);
    $oldest = array_key_last($months);
@endphp
<style>
    .at-month-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 3px;
    }

    .at-month-group .picker-trigger {
        border: none;
        background: transparent;
        font-weight: 600;
        font-size: 0.8rem;
        padding: 2px 5px;
        box-shadow: none !important;
        width: 138px;
    }

    .at-month-nav-btn {
        border: none;
        background: #ffffff;
        color: #334155;
        width: 26px;
        height: 26px;
        border-radius: 7px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        transition: all 0.15s ease;
    }

    .at-month-nav-btn:hover:not(:disabled) {
        background: #e2e8f0;
        color: #0f172a;
    }

    .at-month-nav-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .at-this-month-btn {
        border: none;
        background: #e0e7ff;
        color: #1d4ed8;
        font-size: 0.72rem;
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 7px;
        transition: all 0.15s ease;
        white-space: nowrap;
    }

    .at-this-month-btn:hover:not(:disabled) {
        background: #c7d2fe;
    }

    .at-this-month-btn:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: default;
    }


    .at-month-group {max-width:100%;background:var(--inset);border-color:var(--edge)}
    .at-month-group .picker-trigger {color:var(--ink);min-width:0}
    .at-month-nav-btn {flex-shrink:0;background:var(--surface);color:var(--ink)}
    .at-month-group .dropdown-menu {width:min(274px,86vw);background:var(--surface);color:var(--ink);border-color:var(--edge)}
    .at-month-group .month-grid {display:grid;grid-template-columns:repeat(3,1fr);gap:4px}
    .month-grid button {color:var(--ink);font-size:.82rem}
    .month-grid button:disabled {opacity:.35}
    .month-grid button:is(:hover:not(:disabled),[aria-pressed=true]) {background:#0f2a52;color:white}
    [data-theme=dark] .month-grid button[aria-pressed=true] {background:#315e9b}
    [data-theme=dark] .at-month-nav-btn:hover:not(:disabled) {background:#33445b;color:white}
    @media(max-width:390px){.at-month-group .picker-trigger {font-size:.72rem;padding:2px}.at-this-month-btn{padding:4px}}
</style>
<div class="monthly-card monthly-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 px-3 py-2 mb-3">
    <span class="fw-semibold">Monthly Summary · {{ $month->format('F Y') }}</span>
    <div class="at-month-group dropdown ms-auto" id="workerMonth">
        <button type="button" class="at-month-nav-btn" aria-label="Previous month" data-month="{{ $month->subMonth()->format('Y-m') }}" @disabled($selected === $oldest)><i class="bi bi-chevron-left"></i></button>
        <button type="button" class="picker-trigger d-flex align-items-center justify-content-between gap-1" data-bs-toggle="dropdown"
                data-bs-auto-close="outside" aria-expanded="false" aria-label="Select month, {{ $month->format('F Y') }}">
            {{ $month->format('F Y') }} <i class="bi bi-calendar3"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow p-2">
            @for($year = (int) substr($oldest, 0, 4); $year <= (int) substr($current, 0, 4); $year++)
                <div data-year="{{ $year }}" @if($year !== $month->year) hidden @endif>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <button type="button" class="at-month-nav-btn" aria-label="Previous year" data-target-year="{{ $year - 1 }}" @disabled($year <= (int) substr($oldest, 0, 4))><i class="bi bi-chevron-left"></i></button>
                        <b>{{ $year }}</b>
                        <button type="button" class="at-month-nav-btn" aria-label="Next year" data-target-year="{{ $year + 1 }}" @disabled($year >= (int) substr($current, 0, 4))><i class="bi bi-chevron-right"></i></button>
                    </div>
                    <div class="month-grid">
                        @foreach(['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'] as $label)
                            @php($key = sprintf('%04d-%02d', $year, $loop->iteration))
                            <button type="button" class="btn btn-sm dropdown-item rounded text-center px-1 py-2" data-month="{{ $key }}"
                                    aria-pressed="{{ $key === $selected ? 'true' : 'false' }}" @disabled(!isset($months[$key]))>{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            @endfor
            <div class="d-flex justify-content-between mt-2 border-top pt-1">
                <button type="button" class="btn btn-sm text-body" data-month="">Clear</button>
                <button type="button" class="btn btn-sm text-primary-emphasis" data-month="{{ $current }}">This month</button>
            </div>
        </div>
        <button type="button" class="at-month-nav-btn" aria-label="Next month" data-month="{{ $month->addMonth()->format('Y-m') }}" @disabled($selected === $current)><i class="bi bi-chevron-right"></i></button>
        <button type="button" class="at-this-month-btn" data-month="{{ $current }}">This Month</button>
    </div>
</div>
@push('scripts')
<script>
    document.getElementById('workerMonth').addEventListener('click', event => {
        const button = event.target.closest('button');
        if (!button || button.disabled) return;
        const {month, targetYear} = button.dataset;
        if (targetYear) {
            event.currentTarget.querySelectorAll('[data-year]').forEach(panel => {
                panel.hidden = panel.dataset.year !== targetYear;
                if (!panel.hidden) panel.querySelector('.month-grid button:enabled').focus();
            });
        }
        if (month !== undefined) location.assign(location.pathname + (month ? '?month=' + month : ''));
    });
</script>
@endpush
