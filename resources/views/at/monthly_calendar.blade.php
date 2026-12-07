@extends('at.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <!-- Card Edge Filter -->
                <div class="card-edge-filter-wrap">
                    <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Monthly Report">
                        <i class="bi bi-funnel-fill fs-5"></i>
                    </button>
                    <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 260px;">
                        <form method="GET" action="{{ route('at.report.monthly') }}" id="monthlyFilterForm">
                            <label class="form-label small fw-semibold text-muted mb-1" for="filter_project">Project:</label>
                            <select class="form-select form-select-sm mb-2" id="filter_project" name="project_id">
                                <option value="">All Projects</option>
                                @foreach($projects as $project)
                                <option value="{{ $project->id }}" {{ (int) $selectedProjectId === (int) $project->id ? 'selected' : '' }}>{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1">Select Month:</label>
                            <input
                                type="month"
                                class="form-control form-control-sm no-type-date mb-2"
                                id="filter_month"
                                name="month"
                                value="{{ $selectedMonth }}"
                                max="{{ $maxMonth }}"
                                required>
                        </form>

                        <label class="form-label small fw-semibold text-muted mb-1">Search Employee / Code:</label>
                        <input
                            type="text"
                            class="form-control form-control-sm mb-2"
                            id="workerSearchInput"
                            placeholder="Type name or code...">

                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Role:</label>
                        <select class="form-select form-select-sm" id="roleFilter">
                            <option value="">All Roles</option>
                            <option value="2">Admin</option>
                            <option value="3">Worker / Employee</option>
                        </select>
                    </div>
                </div>

                <!-- Top Header & Export Buttons -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">
                            Monthly Attendance Calendar &mdash; {{ $monthLabel }}
                        </h6>
                    </div>
                    <div class="dt-buttons d-inline-flex gap-1">
                        <a href="{{ route('at.report.monthly.excel', ['month' => $selectedMonth, 'project_id' => $selectedProjectId]) }}" class="buttons-excel dt-button">
                            <span>Excel</span>
                        </a>
                        <a href="{{ route('at.report.monthly.pdf', ['month' => $selectedMonth, 'project_id' => $selectedProjectId]) }}" class="buttons-pdf dt-button">
                            <span>PDF</span>
                        </a>
                    </div>
                </div>

                <!-- Legend -->
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3 small">
                    <span class="fw-bold text-muted">Status Legend:</span>
                    @foreach($statusMeta as $code => $meta)
                    <span class="badge bg-{{ $meta['badge'] }}">
                        {{ $shortCodes[$code] ?? $code }} = {{ $meta['label'] }} ({{ number_format((float) $meta['units'], 1) }})
                    </span>
                    @endforeach
                </div>

                <!-- Calendar Grid -->
                @php
                $grandTotalUnits = 0.0;
                @endphp

                <div class="table-responsive" style="max-height: 580px; overflow: auto;">
                    <table class="table table-bordered table-hover table-sm align-middle mb-0 text-center" id="monthlyCalendarTable" style="font-size: 11px; min-width: 1160px;">
                        <thead class="table-light sticky-top" style="z-index: 3;">
                            <tr>
                                <th class="text-start bg-light" style="min-width: 210px; position: sticky; left: 0; z-index: 4;">
                                    Employee / Worker ({{ $monthLabel }})
                                </th>
                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                    $dayObj=$monthCarbon->copy()->day($d);
                                    $isSunday = $dayObj->isSunday();
                                    @endphp
                                    <th class="{{ $isSunday ? 'text-danger bg-danger-subtle' : '' }}" style="min-width: 30px;" title="{{ $dayObj->format('D, d M Y') }}">
                                        <div>{{ $d }}</div>
                                        <small class="fw-normal" style="font-size: 9px;">{{ substr($dayObj->format('D'), 0, 1) }}</small>
                                    </th>
                                    @endfor
                                    <th class="bg-light" style="min-width: 68px;">Total Units</th>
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
                                <td class="text-start bg-white" style="position: sticky; left: 0; z-index: 2;">
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 200px;">
                                        @if($user->employee_code)
                                        <span class="badge bg-light text-dark border me-1">{{ $user->employee_code }}</span>
                                        @endif
                                        {{ $fullName ?: 'N/A' }}
                                        @if($isAdmin)
                                        <span class="badge bg-info-subtle text-info border ms-1">Admin</span>
                                        @endif
                                    </div>
                                    @if($user->designation)
                                    <small class="text-muted d-block text-truncate" style="max-width: 200px;">{{ $user->designation }}</small>
                                    @endif
                                </td>

                                @for($d = 1; $d <= $daysInMonth; $d++)
                                    @php
                                    $cell=$matrix[$uid][$d] ?? null;
                                    $dayObj=$monthCarbon->copy()->day($d);
                                    $isSunday = $dayObj->isSunday();
                                    @endphp
                                    @if($cell)
                                    @php
                                    $c = $cell['code'];
                                    $meta = $statusMeta[$c] ?? ['label' => 'Unknown', 'badge' => 'secondary'];
                                    $short = $shortCodes[$c] ?? (string) $c;
                                    $tip = $dayObj->format('d-M-Y') . ' - ' . $meta['label'] . ' (' . number_format($cell['units'], 1) . 'u)' . (!empty($cell['remarks']) ? ' | ' . $cell['remarks'] : '');
                                    @endphp
                                    <td title="{{ $tip }}">
                                        <span class="badge bg-{{ $meta['badge'] }}" style="font-size: 10px; padding: 3px 4px;">{{ $short }}</span>
                                    </td>
                                    @else
                                    <td class="{{ $isSunday ? 'bg-danger-subtle text-danger' : 'text-muted' }}" title="{{ $dayObj->format('d-M-Y') }} - Not Marked">
                                        &middot;
                                    </td>
                                    @endif
                                    @endfor

                                    <td class="fw-bold text-dark bg-light">
                                        {{ number_format($totalUnits, 1) }}
                                    </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="{{ $daysInMonth + 2 }}" class="text-muted py-4">
                                    No active employees or admins found.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                        @if($users->count() > 0)
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td class="text-start bg-light" style="position: sticky; left: 0; z-index: 2;">Grand Total Units</td>
                                <td colspan="{{ $daysInMonth }}" class="text-end text-muted">{{ $monthLabel }}</td>
                                <td class="text-success" id="calendarGrandTotal">{{ number_format($grandTotalUnits, 1) }}</td>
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

        function syncFilterActiveState() {
            const hasActive = ($('#filter_month').val() !== maxMonth) ||
                ($('#filter_project').val() !== '') ||
                ($('#workerSearchInput').val().trim() !== '') ||
                ($('#roleFilter').val() !== '' && $('#roleFilter').val() !== null);
            $('#customFilterToggleBtn').toggleClass('active', hasActive);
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
            syncFilterActiveState();
        }

        syncFilterActiveState();

        // --- Custom JavaScript Toggle Handler for Edge Filter ---
        $('#customFilterToggleBtn').on('click', function(e) {
            e.stopPropagation();
            $('#customFilterMenu').toggleClass('show');
        });

        $('#customFilterMenu').on('click', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', function() {
            $('#customFilterMenu').removeClass('show');
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                $('#customFilterMenu').removeClass('show');
            }
        });

        $('#filter_month').on('change', function() {
            if ($(this).val()) {
                document.getElementById('monthlyFilterForm').requestSubmit();
            }
        });

        $('#filter_project').on('change', function() {
            $('#monthlyFilterForm').submit();
        });

        $('#workerSearchInput').on('keyup input', applyCalendarFilters);
        $('#roleFilter').on('change', applyCalendarFilters);
    });
</script>
@endsection
