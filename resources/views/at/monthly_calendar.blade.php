@extends('at.layouts.app')

@section('content')
<style>
    .at-slim-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 10px 14px;
    }
    .at-table-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 0;
        overflow: hidden;
    }

    /* Compact Month Switcher Pill */
    .at-month-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 3px;
    }
    .at-month-group input[type="month"] {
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

    /* Inline Navbar Search */
    .at-nav-search {
        position: relative;
        width: 190px;
    }
    .at-nav-search i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }
    .at-nav-search input {
        padding-left: 30px;
        padding-right: 10px;
        height: 32px;
        font-size: 0.8rem;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        transition: all 0.15s ease;
    }
    .at-nav-search input:focus {
        background: #ffffff;
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }

    /* Compact Export Pill Group */
    .at-export-group .btn {
        height: 32px;
        font-size: 0.76rem;
        font-weight: 600;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        border-color: #cbd5e1;
        background: #ffffff;
        color: #334155;
    }
    .at-export-group .btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Compact Legend Pills */
    .at-legend-pill {
        font-size: 0.72rem;
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 999px;
    }

    /* Calendar Grid */
    .at-monthly-scroll {
        max-height: calc(100vh - 235px);
        min-height: 280px;
        overflow: auto;
    }
    .at-monthly-table {
        font-size: 12px;
        min-width: 1180px;
        margin-bottom: 0;
    }
    .at-monthly-table th,
    .at-monthly-table td {
        vertical-align: middle;
        border-color: #e2e8f0;
    }
    .at-monthly-table thead th {
        background-color: #f8fafc;
        font-size: 0.72rem;
        color: #475569;
    }
    .at-sticky-left {
        position: sticky;
        left: 0;
        z-index: 2;
        box-shadow: 2px 0 6px rgba(15, 23, 42, 0.05);
    }
    .at-sticky-right {
        position: sticky;
        right: 0;
        z-index: 2;
        box-shadow: -2px 0 6px rgba(15, 23, 42, 0.05);
    }
    .at-monthly-table thead .at-sticky-left,
    .at-monthly-table thead .at-sticky-right {
        z-index: 4;
    }
    .at-cell-badge {
        display: inline-block;
        min-width: 24px;
        padding: 3px 5px;
        font-size: 10px;
        font-weight: 700;
        border-radius: 6px;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .at-slim-bar,
    [data-theme="dark"] .at-table-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .at-month-group,
    [data-theme="dark"] .at-nav-search input {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.15);
        color: #f1f5f9;
    }
    [data-theme="dark"] .at-month-nav-btn,
    [data-theme="dark"] .at-export-group .btn {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.16);
        color: #f1f5f9;
    }
    [data-theme="dark"] .at-monthly-table thead th {
        background-color: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] .at-monthly-table td {
        border-color: rgba(255, 255, 255, 0.08);
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar (Title + Month Switcher + Search + Excel/PDF + Daily + Take Attendance) -->
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <!-- Left: Title & Month Switcher -->
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="view-page-title mb-0">
                            <i class="bi bi-calendar3 text-primary me-1"></i>Monthly Sheet
                        </h1>

                        <form method="GET" action="{{ route('at.report.monthly') }}" id="monthlyFilterForm" class="m-0">
                            <input type="hidden" name="project_id" id="hidden_project_id" value="{{ $selectedProjectId }}">
                            <div class="at-month-group" title="Select month">
                                <button type="button" class="at-month-nav-btn" id="prevMonthBtn" title="Previous Month">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <input
                                    type="month"
                                    class="form-control form-control-sm no-type-date"
                                    id="filter_month"
                                    name="month"
                                    value="{{ $selectedMonth }}"
                                    max="{{ $maxMonth }}"
                                    required>
                                <button type="button" class="at-month-nav-btn" id="nextMonthBtn" title="Next Month">
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                                <button type="button" class="at-this-month-btn" id="thisMonthBtn" title="Go to Current Month">
                                    This Month
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Right: Search + Excel/PDF + Daily List + Take Attendance -->
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="workerSearchInput" placeholder="Search worker..." aria-label="Search workers">
                            </div>

                            <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export">
                                <a href="{{ route('at.report.monthly.excel', ['month' => $selectedMonth, 'project_id' => $selectedProjectId]) }}" class="btn" title="Download Excel">
                                    <i class="bi bi-file-earmark-excel text-success"></i>
                                    <span class="d-none d-xl-inline">Excel</span>
                                </a>
                                <a href="{{ route('at.report.monthly.pdf', ['month' => $selectedMonth, 'project_id' => $selectedProjectId]) }}" class="btn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    <span class="d-none d-xl-inline">PDF</span>
                                </a>
                            </div>
                            <div class="dropdown flex-shrink-0">
                                <button type="button" class="btn card-edge-filter-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Filter attendance" title="Filter attendance">
                                    <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end p-3">
                                    <select class="form-select form-select-sm mb-2" id="filter_project">
                                        <option value="">All Sites</option>
                                        @foreach($projects as $project)
                                            <option value="{{ $project->id }}" {{ (int) $selectedProjectId === (int) $project->id ? 'selected' : '' }}>
                                                {{ $project->project_name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <select class="form-select form-select-sm mb-2" id="roleFilter">
                                        <option value="">All Roles</option>
                                        <option value="2">Admin</option>
                                        <option value="3">Worker</option>
                                    </select>

                                    <button type="button" class="btn btn-outline-secondary btn-sm px-2" id="resetFiltersBtn" title="Clear Filters" style="border-radius: 8px; font-size: 0.76rem; display: none;">
                                        <i class="bi bi-x-circle me-1"></i>Clear
                                    </button>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('at.attendance.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-list-check me-1"></i>Daily List
                        </a>

                        <a href="{{ route('at.attendance.create') }}" class="btn view-page-action">
                            <i class="bi bi-plus-circle-fill me-1"></i>Take Attendance
                        </a>
                    </div>
                </div>
            </header>

            <!-- Row 2: Compact Status Guide + Site & Role Filters -->
            <div class="at-slim-bar shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <span class="text-muted fw-bold me-1" style="font-size: 0.72rem; text-transform: uppercase;">Guide:</span>
                        @foreach($statusMeta as $code => $meta)
                            <span class="badge bg-{{ $meta['badge'] }} at-legend-pill" title="{{ $meta['label'] }} ({{ number_format((float) $meta['units'], 1) }} days)">
                                {{ $shortCodes[$code] ?? $code }}: {{ number_format((float) $meta['units'], 1) }}
                            </span>
                        @endforeach
                    </div>

                </div>
            </div>

            <!-- Row 3: Edge-to-Edge Calendar Grid Card -->
            @php
                $grandTotalUnits = 0.0;
            @endphp

            <div class="at-table-card shadow-sm">
                <div class="table-responsive at-monthly-scroll">
                    <table class="table table-bordered table-hover table-sm align-middle text-center at-monthly-table" id="monthlyCalendarTable">
                        <thead class="table-light sticky-top" style="z-index: 3;">
                            <tr>
                                <th class="text-start bg-light py-2 ps-3 at-sticky-left" style="min-width: 220px;">
                                    Worker Name <span class="text-muted fw-normal">({{ $monthLabel }})</span>
                                </th>
                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                        $dayObj = $monthCarbon->copy()->day($d);
                                        $isSunday = $dayObj->isSunday();
                                    @endphp
                                    <th class="py-2 {{ $isSunday ? 'text-danger bg-danger-subtle' : '' }}" style="min-width: 34px;" title="{{ $dayObj->format('D, d M Y') }}">
                                        <div class="fw-bold">{{ $d }}</div>
                                        <small class="fw-normal d-block" style="font-size: 9px;">{{ substr($dayObj->format('D'), 0, 1) }}</small>
                                    </th>
                                @endfor
                                <th class="bg-light py-2 at-sticky-right" style="min-width: 82px;">Total Days</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                @php
                                    $uid = (int) $user->id;
                                    $roleId = (int) $user->role;
                                    $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                                    $isAdmin = $roleId === 2;
                                    $searchKey = strtolower($fullName . ' ' . ($user->employee_code ?? '') . ' ' . ($user->designation ?? ''));
                                    $totalUnits = (float) ($userTotals[$uid] ?? 0.0);
                                    $grandTotalUnits += $totalUnits;
                                @endphp
                                <tr class="calendar-user-row" data-search="{{ $searchKey }}" data-role="{{ $roleId }}" data-units="{{ $totalUnits }}">
                                    <td class="text-start bg-white py-2 ps-3 at-sticky-left">
                                        <div class="fw-bold text-dark text-truncate" style="max-width: 205px;">
                                            {{ $fullName ?: 'N/A' }}
                                            @if($user->employee_code)
                                                <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 0.68rem;">{{ $user->employee_code }}</span>
                                            @endif
                                            @if($isAdmin)
                                                <span class="badge bg-info-subtle text-info border ms-1" style="font-size: 0.68rem;">Admin</span>
                                            @endif
                                        </div>
                                        @if($user->designation)
                                            <small class="text-muted d-block text-truncate" style="max-width: 205px; font-size: 0.72rem;">{{ $user->designation }}</small>
                                        @endif
                                    </td>

                                    @for($d = 1; $d <= $daysInMonth; $d++)
                                        @php
                                            $cell = $matrix[$uid][$d] ?? null;
                                            $dayObj = $monthCarbon->copy()->day($d);
                                            $isSunday = $dayObj->isSunday();
                                        @endphp
                                        @if($cell)
                                            @php
                                                $c = $cell['code'];
                                                $meta = $statusMeta[$c] ?? ['label' => 'Unknown', 'badge' => 'secondary'];
                                                $short = $shortCodes[$c] ?? (string) $c;
                                                $tip = $dayObj->format('d M Y') . ' - ' . $meta['label'] . ' (' . number_format($cell['units'], 1) . ' days)' . (!empty($cell['remarks']) ? ' | ' . $cell['remarks'] : '');
                                            @endphp
                                            <td class="{{ $isSunday ? 'bg-danger-subtle bg-opacity-25' : '' }}" title="{{ $tip }}">
                                                <span class="badge bg-{{ $meta['badge'] }} at-cell-badge">{{ $short }}</span>
                                            </td>
                                        @else
                                            <td class="{{ $isSunday ? 'bg-danger-subtle text-danger' : 'text-muted' }}" title="{{ $dayObj->format('d M Y') }} - Not Marked">
                                                &middot;
                                            </td>
                                        @endif
                                    @endfor

                                    <td class="fw-bold text-dark bg-light at-sticky-right">
                                        {{ number_format($totalUnits, 1) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $daysInMonth + 2 }}" class="text-muted py-5">
                                        <i class="bi bi-people d-block mb-2" style="font-size: 28px;"></i>
                                        No active workers or admins found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if($users->count() > 0)
                            <tfoot class="table-light fw-bold">
                                <tr>
                                    <td class="text-start bg-light py-2 ps-3 at-sticky-left">Grand Total Days</td>
                                    <td colspan="{{ $daysInMonth }}" class="text-end text-muted py-2 pe-3">{{ $monthLabel }}</td>
                                    <td class="text-success bg-light py-2 at-sticky-right fs-6" id="calendarGrandTotal">{{ number_format($grandTotalUnits, 1) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const maxMonth = "{{ $maxMonth }}";

        function shiftMonth(deltaMonths) {
            const currentVal = $('#filter_month').val() || maxMonth;
            const parts = currentVal.split('-').map(Number);
            const dt = new Date(parts[0], (parts[1] - 1) + deltaMonths, 1);
            const y = dt.getFullYear();
            const m = String(dt.getMonth() + 1).padStart(2, '0');
            const nextStr = `${y}-${m}`;

            if (nextStr > maxMonth) {
                if (typeof showAlert === 'function') {
                    showAlert('warning', 'Future months beyond ' + maxMonth + ' are not allowed.');
                }
                return;
            }

            $('#filter_month').val(nextStr);
            document.getElementById('monthlyFilterForm').requestSubmit();
        }

        function syncMonthNavButtons() {
            const currentVal = $('#filter_month').val() || maxMonth;
            $('#nextMonthBtn').prop('disabled', currentVal >= maxMonth);
            $('#thisMonthBtn').prop('disabled', currentVal === maxMonth);
        }

        function syncClearButton() {
            const hasActive = ($('#workerSearchInput').val().trim() !== '') ||
                ($('#roleFilter').val() !== '') ||
                ($('#filter_project').val() !== '');
            $('#resetFiltersBtn').toggle(hasActive);
        }

        function applyCalendarFilters() {
            const term = $('#workerSearchInput').val().toLowerCase().trim();
            const roleVal = $('#roleFilter').val();
            let visibleTotal = 0.0;

            $('#monthlyCalendarTable tbody tr.calendar-user-row').each(function() {
                const row = $(this);
                const haystack = String(row.data('search') || '');
                const rowRole = String(row.data('role') || '');
                const rowUnits = parseFloat(row.data('units') || 0);

                const matchesSearch = !term || haystack.indexOf(term) !== -1;
                const matchesRole = !roleVal || rowRole === roleVal;
                const isVisible = matchesSearch && matchesRole;

                row.toggle(isVisible);
                if (isVisible) {
                    visibleTotal += rowUnits;
                }
            });

            if ($('#calendarGrandTotal').length) {
                $('#calendarGrandTotal').text(visibleTotal.toFixed(1));
            }
            syncClearButton();
        }

        syncMonthNavButtons();
        syncClearButton();

        $('#prevMonthBtn').on('click', function() { shiftMonth(-1); });
        $('#nextMonthBtn').on('click', function() { shiftMonth(1); });
        $('#thisMonthBtn').on('click', function() {
            $('#filter_month').val(maxMonth);
            document.getElementById('monthlyFilterForm').requestSubmit();
        });

        $('#filter_month').on('change', function() {
            if ($(this).val()) {
                document.getElementById('monthlyFilterForm').requestSubmit();
            }
        });

        $('#filter_project').on('change', function() {
            $('#hidden_project_id').val($(this).val());
            $('#monthlyFilterForm').submit();
        });

        $('#resetFiltersBtn').on('click', function() {
            $('#workerSearchInput').val('');
            $('#roleFilter').val('');
            if ($('#filter_project').val() !== '') {
                $('#filter_project').val('');
                $('#hidden_project_id').val('');
                $('#monthlyFilterForm').submit();
            } else {
                applyCalendarFilters();
            }
        });

        $('#workerSearchInput').on('keyup input', applyCalendarFilters);
        $('#roleFilter').on('change', applyCalendarFilters);
    });
</script>
@endsection