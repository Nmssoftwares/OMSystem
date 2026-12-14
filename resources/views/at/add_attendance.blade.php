@extends('at.layouts.app')

@section('content')
<style>
    .at-register-page {
        padding-bottom: 100px;
    }

    .at-register-page .error:empty {
        display: none !important;
    }

    /* Compact Date Switcher Pill */
    .at-date-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 3px;
    }

    .at-date-group input[type="date"] {
        border: none;
        background: transparent;
        font-weight: 600;
        font-size: 0.8rem;
        padding: 2px 5px;
        box-shadow: none !important;
        width: 126px;
    }

    .at-date-nav-btn {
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

    .at-date-nav-btn:hover:not(:disabled) {
        background: #e2e8f0;
        color: #0f172a;
    }

    .at-date-nav-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    .at-today-btn {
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

    .at-today-btn:hover:not(:disabled) {
        background: #c7d2fe;
    }

    .at-today-btn:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: default;
    }

    /* Mode Switcher */
    .at-mode-group .btn {
        height: 32px;
        display: inline-flex;
        align-items: center;
        font-size: 0.76rem;
        padding: 0 10px;
        white-space: nowrap;
    }

    /* Register Rows */
    .at-reg-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .at-reg-row {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-left: 5px solid #198754;
        border-radius: 12px;
        padding: 10px 14px;
        transition: all 0.16s ease;
    }

    .at-reg-row:hover {
        box-shadow: 0 5px 14px rgba(15, 23, 42, 0.06);
        transform: translateY(-1px);
    }

    .at-reg-row[data-tone="success"] {
        border-left-color: #198754;
    }

    .at-reg-row[data-tone="danger"] {
        border-left-color: #dc3545;
        background: #fffafb;
    }

    .at-reg-row[data-tone="warning"] {
        border-left-color: #f59e0b;
        background: #fffdf5;
    }

    .at-reg-row[data-tone="info"] {
        border-left-color: #0d6efd;
        background: #f8fbff;
    }

    .at-avatar {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        font-size: 0.76rem;
        font-weight: 800;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: all 0.16s ease;
        background: #dcfce7;
        color: #166534;
    }

    .at-reg-row[data-tone="success"] .at-avatar {
        background: #dcfce7;
        color: #166534;
    }

    .at-reg-row[data-tone="danger"] .at-avatar {
        background: #fee2e2;
        color: #991b1b;
    }

    .at-reg-row[data-tone="warning"] .at-avatar {
        background: #fef3c7;
        color: #92400e;
    }

    .at-reg-row[data-tone="info"] .at-avatar {
        background: #dbeafe;
        color: #1e40af;
    }

    .at-pill-group {
        display: flex;
        flex-wrap: nowrap;
        gap: 5px;
    }

    .at-status-btn {
        border-radius: 8px;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 6px 10px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        transition: all 0.14s ease;
        cursor: pointer;
        line-height: 1.1;
    }

    .at-status-btn:hover {
        border-color: #94a3b8;
        background: #f1f5f9;
    }

    .at-status-btn.active[data-tone="success"] {
        background: #198754;
        border-color: #198754;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(25, 135, 84, 0.25);
    }

    .at-status-btn.active[data-tone="danger"] {
        background: #dc3545;
        border-color: #dc3545;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(220, 53, 69, 0.25);
    }

    .at-status-btn.active[data-tone="warning"] {
        background: #f59e0b;
        border-color: #f59e0b;
        color: #111827;
        box-shadow: 0 2px 6px rgba(245, 158, 11, 0.25);
    }

    .at-status-btn.active[data-tone="info"] {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(13, 110, 253, 0.25);
    }

    .at-units-chip {
        display: inline-block;
        min-width: 46px;
        text-align: center;
        padding: 4px 7px;
        border-radius: 8px;
        background: #f1f5f9;
        font-weight: 700;
        font-size: 0.78rem;
        color: #334155;
    }

    .at-note-btn {
        border-radius: 8px;
        font-size: 0.74rem;
        padding: 4px 9px;
        white-space: nowrap;
    }

    .at-note-btn.has-note {
        border-color: #0d6efd;
        color: #0d6efd;
        background: #eff6ff;
    }

    /* Floating Dock + Live Progress Bar */
    .at-floating-dock {
        position: fixed;
        bottom: 14px;
        left: 50%;
        transform: translateX(-50%);
        width: calc(100% - 40px);
        max-width: 1000px;
        background: #1d3557;
        color: #ffffff;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 14px 34px rgba(15, 23, 42, 0.28);
        z-index: 990;
    }

    .at-dock-progress {
        height: 4px;
        width: 100%;
        display: flex;
        background: rgba(255, 255, 255, 0.12);
    }

    .at-dock-progress .seg {
        height: 100%;
        transition: width 0.25s ease;
    }

    .at-dock-body {
        padding: 10px 16px;
    }

    .at-dock-filter {
        font-size: 0.75rem;
        font-weight: 700;
        padding: 5px 10px;
        border-radius: 999px;
        border: 1.5px solid transparent;
        color: #ffffff;
        cursor: pointer;
        transition: all 0.15s ease;
        user-select: none;
    }

    .at-dock-filter:hover {
        opacity: 0.92;
        transform: translateY(-1px);
    }

    .at-dock-filter.active-filter {
        border-color: #ffffff;
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.22);
    }

    .at-total-days-pill {
        font-size: 0.76rem;
        font-weight: 700;
        padding: 5px 11px;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.16);
        color: #f8fafc;
    }

    .at-selected-row {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-left: 4px solid #0d6efd;
        border-radius: 12px;
        padding: 14px 12px;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .at-reg-row,
    [data-theme="dark"] .at-selected-row,
    [data-theme="dark"] .at-specific-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }

    [data-theme="dark"] .at-date-group {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.15);
        color: #f1f5f9;
    }

    [data-theme="dark"] .at-date-nav-btn,
    [data-theme="dark"] .at-units-chip {
        background: rgba(255, 255, 255, 0.08);
        color: #e2e8f0;
    }
</style>

<section class="section at-register-page">
    <form id="addAttendanceForm" novalidate>
        @csrf

        <!-- Unified Page Header (Matches Daily List & Monthly Sheet) -->
        <header class="view-page-header shadow-sm mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <!-- Left: Title + Compact Date Switcher -->
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h1 class="view-page-title mb-0">
                        <i class="bi bi-calendar-check text-primary me-1" aria-hidden="true"></i>Take Attendance
                    </h1>

                    <div class="at-date-group" title="Select attendance date">
                        <button type="button" class="at-date-nav-btn" id="prevDateBtn" title="Previous Day">
                            <i class="bi bi-chevron-left" aria-hidden="true"></i>
                        </button>
                        <input
                            type="date"
                            class="form-control form-control-sm no-type-date"
                            id="attendance_date"
                            name="attendance_date"
                            value="{{ $maxDate }}"
                            min="{{ $minDate }}"
                            max="{{ $maxDate }}"
                            onkeydown="return false"
                            onpaste="return false"
                            autocomplete="off"
                            onclick="try{this.showPicker?.()}catch(e){}"
                            required>
                        <button type="button" class="at-date-nav-btn" id="nextDateBtn" title="Next Day">
                            <i class="bi bi-chevron-right" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="at-today-btn" id="todayDateBtn" title="Go to Today">
                            Today
                        </button>
                    </div>
                </div>

                <!-- Right: Search + All Present + Mode Toggle + Site -->
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search" id="allWorkersSearchWrap">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="quickWorkerSearch" placeholder="Find worker..." aria-label="Find workers">
                        </div>

                        <button type="button" class="btn btn-outline-success btn-sm fw-semibold px-3 text-nowrap" id="setAllPresentBtn" title="Set All Present" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-check2-all me-1" aria-hidden="true"></i><span>All Present</span>
                        </button>
                    </div>

                    <div class="btn-group btn-group-sm at-mode-group" role="group" aria-label="Attendance Entry Mode">
                        <input type="radio" class="btn-check" name="entry_mode" id="mode_all_workers" value="all" checked>
                        <label class="btn btn-outline-primary fw-semibold" for="mode_all_workers" style="border-radius: 8px 0 0 8px;">
                            All ({{ $workers->count() }})
                        </label>

                        <input type="radio" class="btn-check" name="entry_mode" id="mode_selected_workers" value="selected">
                        <label class="btn btn-outline-primary fw-semibold" for="mode_selected_workers" style="border-radius: 0 8px 8px 0;">
                            Specific
                        </label>
                    </div>

                    <select class="form-select form-select-sm" id="project_id" name="project_id" style="width: 155px; height: 32px; border-radius: 8px; font-size: 0.78rem;" title="Site / Project">
                        <option value="">General Site (All)</option>
                        @foreach(($projects ?? collect()) as $project)
                        <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Inline Validation Errors (only visible if triggered) -->
            <small class="text-danger error mt-1" id="attendance_date_error"></small>
            <small class="text-danger error mt-1" id="project_id_error"></small>
        </header>

        <!-- ========================================================= -->
        <!-- MODE 1: COLOR-CODED REGISTER LIST                         -->
        <!-- ========================================================= -->
        <div id="allWorkersContainer">
            @if($workers->isEmpty())
            <div class="alert alert-warning rounded-3 mb-3 py-2 small">
                <i class="bi bi-exclamation-triangle me-2"></i>No active workers found in this company.
            </div>
            @else
            <div class="at-reg-list" id="allWorkersList">
                @foreach($workers as $idx => $worker)
                @php
                $fullName = trim($worker->first_name . ' ' . $worker->last_name);
                $initials = strtoupper(substr($worker->first_name ?? 'W', 0, 1) . substr($worker->last_name ?? '', 0, 1));
                $searchKey = strtolower($fullName . ' ' . ($worker->employee_code ?? '') . ' ' . ($worker->designation ?? '') . ' ' . ($worker->phone ?? ''));
                @endphp
                <div class="at-reg-row all-worker-row" data-search="{{ $searchKey }}" data-tone="success" data-group="present">
                    <input type="hidden" name="entries[{{ $idx }}][user_id]" value="{{ $worker->id }}" class="all-mode-input">

                    <div class="row g-2 align-items-center">
                        <!-- Worker Info + Colored Initials Avatar -->
                        <div class="col-md-4 col-lg-4 d-flex align-items-center gap-2">
                            <span class="at-avatar">{{ $initials }}</span>
                            <div class="min-w-0">
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                    <span class="text-muted fw-normal me-1" style="font-size: 0.75rem;">{{ $idx + 1 }}.</span>{{ $fullName }}
                                    @if($worker->employee_code)
                                    <span class="badge bg-light text-secondary border fw-normal ms-1" style="font-size: 0.68rem;">{{ $worker->employee_code }}</span>
                                    @endif
                                </div>
                                @if($worker->designation || $worker->phone)
                                <small class="text-muted d-block text-truncate" style="font-size: 0.74rem;">
                                    {{ $worker->designation ?? '' }}{{ ($worker->designation && $worker->phone) ? ' • ' : '' }}{{ $worker->phone ?? '' }}
                                </small>
                                @endif
                            </div>
                        </div>

                        <!-- Status Buttons -->
                        <div class="col-md-5 col-lg-5">
                            <select name="entries[{{ $idx }}][attendance_code]" class="form-select form-select-sm status-select all-mode-input d-none" required>
                                @foreach($statusMeta as $code => $meta)
                                <option value="{{ $code }}" data-units="{{ number_format($meta['units'], 1) }}" {{ (int)$code === 1 ? 'selected' : '' }}>
                                    {{ $meta['label'] }}
                                </option>
                                @endforeach
                            </select>

                            <div class="at-pill-group">
                                @foreach($statusMeta as $code => $meta)
                                @php
                                $codeInt = (int) $code;
                                $shortText = match($codeInt) {
                                1 => 'P',
                                2 => 'HD',
                                0 => 'A',
                                3 => '1.5x',
                                4 => '2.0x',
                                5 => '2.5x',
                                default => $meta['label'],
                                };
                                $tone = match($codeInt) {
                                1 => 'success',
                                2 => 'warning',
                                0 => 'danger',
                                default => 'info',
                                };
                                @endphp
                                <button type="button"
                                    class="at-status-btn {{ $codeInt === 1 ? 'active' : '' }}"
                                    data-code="{{ $code }}"
                                    data-tone="{{ $tone }}"
                                    title="{{ $meta['label'] }}">
                                    {{ $shortText }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Days Chip + Smart Note Toggle -->
                        <div class="col-md-3 col-lg-3 d-flex align-items-center justify-content-md-end gap-2">
                            <span class="at-units-chip day-units-badge">1.0 d</span>
                            <button type="button" class="btn btn-outline-secondary btn-sm at-note-btn toggleNoteBtn" title="Add or edit note">
                                <i class="bi bi-chat-left-text me-1"></i>Note
                            </button>
                        </div>
                    </div>

                    <!-- Expandable Inline Note -->
                    <div class="note-input-wrap mt-2 pt-2 border-top" style="display: none;">
                        <input type="text" class="form-control form-control-sm all-mode-input note-field" name="entries[{{ $idx }}][remarks]" maxlength="255" placeholder="Write a short note or overtime reason for {{ $fullName }}...">
                    </div>
                </div>
                @endforeach
            </div>

            <!-- Empty Filter Message -->
            <div id="emptyFilterState" class="text-center text-muted py-4" style="display: none;">
                <i class="bi bi-funnel d-block mb-1" style="font-size: 22px;"></i>
                <small>No workers match this filter. Click the active chip below to show everyone.</small>
            </div>
            @endif
        </div>

        <!-- ========================================================= -->
        <!-- MODE 2: PICK SPECIFIC WORKERS                             -->
        <!-- ========================================================= -->
        <div id="selectedWorkersContainer" style="display: none;">
            <div class="card-soft p-3 p-md-4 bg-white shadow-sm at-specific-card">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                    <div>
                        <h2 class="h6 fw-bold text-dark mb-0">
                            <i class="bi bi-person-plus text-primary me-1" aria-hidden="true"></i>Pick Specific Workers / Admins
                        </h2>
                        <small class="text-muted">Select individual staff members and set their attendance status.</small>
                    </div>
                    <button type="button" class="btn btn-primary btn-sm fw-semibold px-3 text-nowrap" id="addRowBtn" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Worker
                    </button>
                </div>

                <div id="attendanceRowsContainer" class="d-flex flex-column gap-3">
                    <div class="attendance-row at-selected-row row g-3 align-items-center mx-0">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="entries[0][user_id]" id="specific_worker_0" class="form-select worker-select selected-mode-input" disabled required>
                                    <option value="">Choose worker or admin...</option>
                                    @foreach($selectableUsers as $u)
                                    @php
                                    $uName = trim($u->first_name . ' ' . $u->last_name);
                                    $roleTag = (int) $u->role === 2 ? ' [Admin]' : '';
                                    $metaTag = $u->employee_code ? ' (' . $u->employee_code . ')' : ($u->phone ? ' (' . $u->phone . ')' : '');
                                    @endphp
                                    <option value="{{ $u->id }}">{{ $uName }}{{ $roleTag }}{{ $metaTag }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="specific_worker_0">Worker / Admin*</label>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="input-floating-wrap">
                                <select name="entries[0][attendance_code]" id="specific_status_0" class="form-select status-select selected-mode-input" disabled required>
                                    @foreach($statusMeta as $code => $meta)
                                    <option value="{{ $code }}" data-units="{{ number_format($meta['units'], 1) }}" {{ (int)$code === 1 ? 'selected' : '' }}>
                                        {{ $meta['label'] }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="specific_status_0">Status*</label>
                            </div>
                        </div>

                        <div class="col-md-1">
                            <div class="input-floating-wrap">
                                <input type="text" id="specific_days_0" class="form-control text-center fw-bold day-units-preview" value="1.0" placeholder=" " readonly tabindex="-1">
                                <label class="form-label-joint" for="specific_days_0">Days</label>
                            </div>
                        </div>

                        <div class="col-md-4 specific-note-col">
                            <div class="input-floating-wrap">
                                <input type="text" id="specific_note_0" class="form-control selected-mode-input" name="entries[0][remarks]" maxlength="255" placeholder=" " disabled>
                                <label class="form-label-joint" for="specific_note_0">Note</label>
                            </div>
                        </div>

                        <div class="col-md-1 text-center specific-remove-col" style="display: none;">
                            <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Floating Bottom Dock with Live Segmented Progress Bar -->
        <div class="at-floating-dock">
            <div class="at-dock-progress" id="dockProgressBar">
                <div class="seg" id="progPresent" style="width: 100%; background: #22c55e;"></div>
                <div class="seg" id="progHalf" style="width: 0%; background: #f59e0b;"></div>
                <div class="seg" id="progAbsent" style="width: 0%; background: #ef4444;"></div>
                <div class="seg" id="progOt" style="width: 0%; background: #3b82f6;"></div>
            </div>

            <div class="at-dock-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                <!-- Clickable Status Filters + Total Days -->
                <div id="liveSummaryWrap" class="d-flex flex-wrap align-items-center gap-2">
                    <span class="at-dock-filter" data-filter="present" title="Filter Present" style="background: rgba(34, 197, 94, 0.35);">
                        P: <strong id="livePresentCount">{{ $workers->count() }}</strong>
                    </span>
                    <span class="at-dock-filter" data-filter="half" title="Filter Half Day" style="background: rgba(245, 158, 11, 0.35);">
                        HD: <strong id="liveHalfCount">0</strong>
                    </span>
                    <span class="at-dock-filter" data-filter="absent" title="Filter Absent" style="background: rgba(239, 68, 68, 0.42);">
                        A: <strong id="liveAbsentCount">0</strong>
                    </span>
                    <span class="at-dock-filter" data-filter="ot" title="Filter Overtime" style="background: rgba(59, 130, 246, 0.42);">
                        OT: <strong id="liveOtCount">0</strong>
                    </span>
                    <span class="at-total-days-pill d-none d-sm-inline-block">
                        Total: <strong id="liveTotalDays">{{ number_format($workers->count(), 1) }}</strong> d
                    </span>
                </div>

                <!-- Actions -->
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-light btn-sm px-3 fw-semibold" id="clearBtn" style="border-radius: 10px;">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                    </button>
                    <button type="submit" class="btn btn-light text-primary btn-sm px-4 py-2 fw-bold shadow-sm" id="saveBtn" style="border-radius: 10px;">
                        <i class="bi bi-check-circle-fill me-1"></i> Save Attendance
                    </button>
                </div>
            </div>
        </div>
    </form>
</section>
@endsection

@section('scripts')
<script id="at-options-data" type="application/json">
    @json(['workers' => $workerOptionItems, 'statuses' => $statusOptionItems])
</script>
<script>
    let rowIndex = 0;
    let activeStatusFilter = null;
    const atOptionsData = JSON.parse(document.getElementById('at-options-data').textContent || '{}');
    const workerOptionItems = atOptionsData.workers || [];
    const statusOptionItems = atOptionsData.statuses || [];

    let workerOptions = '<option value="">Choose worker or admin...</option>';
    workerOptionItems.forEach(function(item) {
        workerOptions += `<option value="${item.id}">${$('<div>').text(item.label).html()}</option>`;
    });

    let statusOptions = '';
    statusOptionItems.forEach(function(item) {
        const isSelected = item.selected ? 'selected' : '';
        statusOptions += `<option value="${item.code}" data-units="${item.units}" ${isSelected}>${$('<div>').text(item.label).html()}</option>`;
    });

    function applyRowFilters() {
        const term = $('#quickWorkerSearch').val().toLowerCase().trim();
        let visibleCount = 0;

        $('#allWorkersList .all-worker-row').each(function() {
            const $row = $(this);
            const haystack = String($row.data('search') || '');
            const rowGroup = String($row.attr('data-group') || '');

            const matchesSearch = !term || haystack.indexOf(term) !== -1;
            const matchesStatus = !activeStatusFilter || rowGroup === activeStatusFilter;
            const show = matchesSearch && matchesStatus;

            $row.toggle(show);
            if (show) visibleCount++;
        });

        $('#emptyFilterState').toggle(visibleCount === 0 && $('#allWorkersList .all-worker-row').length > 0);
    }

    function updateLiveSummary() {
        let present = 0,
            half = 0,
            absent = 0,
            ot = 0,
            totalDays = 0;
        const $rows = $('#allWorkersList .all-worker-row');
        const total = $rows.length || 1;

        $rows.each(function() {
            const $select = $(this).find('.status-select');
            const val = parseInt($select.val(), 10);
            const units = parseFloat($select.find('option:selected').data('units') || 0);
            totalDays += units;

            if (val === 1) {
                present++;
                $(this).attr('data-group', 'present');
            } else if (val === 2) {
                half++;
                $(this).attr('data-group', 'half');
            } else if (val === 0) {
                absent++;
                $(this).attr('data-group', 'absent');
            } else if (val >= 3) {
                ot++;
                $(this).attr('data-group', 'ot');
            }
        });

        $('#livePresentCount').text(present);
        $('#liveHalfCount').text(half);
        $('#liveAbsentCount').text(absent);
        $('#liveOtCount').text(ot);
        $('#liveTotalDays').text(totalDays.toFixed(1));

        $('#progPresent').css('width', ((present / total) * 100) + '%');
        $('#progHalf').css('width', ((half / total) * 100) + '%');
        $('#progAbsent').css('width', ((absent / total) * 100) + '%');
        $('#progOt').css('width', ((ot / total) * 100) + '%');
    }

    function syncWorkerDropdowns() {
        let selectedIds = [];
        $('.worker-select').each(function() {
            let val = $(this).val();
            if (val) selectedIds.push(val);
        });

        $('.worker-select').each(function() {
            let currentSelect = $(this);
            let currentVal = currentSelect.val();

            currentSelect.find('option').each(function() {
                let optVal = $(this).val();
                if (!optVal) return;

                if (selectedIds.includes(optVal) && optVal !== currentVal) {
                    $(this).prop('disabled', true).hide();
                } else {
                    $(this).prop('disabled', false).show();
                }
            });
        });
    }

    function switchEntryMode(mode) {
        $('.is-invalid').removeClass('is-invalid');
        $('.error').html('');

        if (mode === 'all') {
            $('#allWorkersContainer').show();
            $('#allWorkersSearchWrap').show();
            $('#liveSummaryWrap').show();
            $('#dockProgressBar').show();
            $('#setAllPresentBtn').show();
            $('#selectedWorkersContainer').hide();
            $('.all-mode-input').prop('disabled', false);
            $('.selected-mode-input').prop('disabled', true);
            updateLiveSummary();
        } else {
            $('#allWorkersContainer').hide();
            $('#allWorkersSearchWrap').hide();
            $('#liveSummaryWrap').hide();
            $('#dockProgressBar').hide();
            $('#setAllPresentBtn').hide();
            $('#selectedWorkersContainer').show();
            $('.all-mode-input').prop('disabled', true);
            $('.selected-mode-input').prop('disabled', false);
            toggleRemoveButtons();
            syncWorkerDropdowns();
        }
    }

    function toggleRemoveButtons() {
        const hasMultiple = $('.attendance-row').length > 1;
        $('.specific-remove-col').toggle(hasMultiple);
        $('.specific-note-col')
            .toggleClass('col-md-3', hasMultiple)
            .toggleClass('col-md-4', !hasMultiple);
    }

    $(document).ready(function() {
        const minDate = "{{ $minDate }}";
        const maxDate = "{{ $maxDate }}";

        function formatLocalDate(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function syncDateNavButtons() {
            const currentVal = $('#attendance_date').val() || maxDate;
            $('#prevDateBtn').prop('disabled', currentVal <= minDate);
            $('#nextDateBtn').prop('disabled', currentVal >= maxDate);
            $('#todayDateBtn').prop('disabled', currentVal === maxDate);
        }

        function shiftAttendanceDate(deltaDays) {
            const currentVal = $('#attendance_date').val() || maxDate;
            const parts = currentVal.split('-').map(Number);
            const dt = new Date(parts[0], parts[1] - 1, parts[2] + deltaDays);
            const nextStr = formatLocalDate(dt);

            if (nextStr < minDate || nextStr > maxDate) return;
            $('#attendance_date').val(nextStr).trigger('change');
        }

        syncDateNavButtons();
        switchEntryMode('all');

        $('#prevDateBtn').on('click', function() {
            shiftAttendanceDate(-1);
        });
        $('#nextDateBtn').on('click', function() {
            shiftAttendanceDate(1);
        });
        $('#todayDateBtn').on('click', function() {
            $('#attendance_date').val(maxDate).trigger('change');
        });

        $('input[name="entry_mode"]').on('change', function() {
            switchEntryMode($(this).val());
        });

        // Clickable Dock Status Filter Chips
        $(document).on('click', '.at-dock-filter', function() {
            const filter = $(this).data('filter');
            if (activeStatusFilter === filter) {
                activeStatusFilter = null;
                $('.at-dock-filter').removeClass('active-filter');
            } else {
                activeStatusFilter = filter;
                $('.at-dock-filter').removeClass('active-filter');
                $(this).addClass('active-filter');
            }
            applyRowFilters();
        });

        // Smart Note Toggle
        $(document).on('click', '.toggleNoteBtn', function() {
            const $row = $(this).closest('.at-reg-row');
            const $wrap = $row.find('.note-input-wrap');
            $wrap.slideToggle(140, function() {
                if ($wrap.is(':visible')) {
                    $wrap.find('input').focus();
                }
            });
        });

        $(document).on('input', '.note-field', function() {
            const hasVal = $(this).val().trim().length > 0;
            $(this).closest('.at-reg-row').find('.toggleNoteBtn').toggleClass('has-note', hasVal);
        });

        // 1-Click Status Pill Handler
        $(document).on('click', '.at-status-btn', function() {
            const $btn = $(this);
            const code = $btn.data('code');
            const tone = $btn.data('tone');
            const $row = $btn.closest('.at-reg-row');

            $row.attr('data-tone', tone);
            $row.find('.at-status-btn').removeClass('active');
            $btn.addClass('active');
            $row.find('.status-select').val(String(code)).trigger('change');
            updateLiveSummary();
            if (activeStatusFilter) applyRowFilters();
        });

        $('#quickWorkerSearch').on('keyup input', applyRowFilters);

        $('#setAllPresentBtn').on('click', function() {
            activeStatusFilter = null;
            $('.at-dock-filter').removeClass('active-filter');
            $('#allWorkersList .all-worker-row').each(function() {
                $(this).attr('data-tone', 'success');
                $(this).find('.status-select').val('1');
                $(this).find('.day-units-badge').text('1.0 d');
                $(this).find('.at-status-btn').removeClass('active');
                $(this).find('.at-status-btn[data-code="1"]').addClass('active');
            });
            updateLiveSummary();
            applyRowFilters();
        });

        $('#attendance_date').on('change', function() {
            let val = $(this).val();
            $('#attendance_date_error').text('');
            $(this).removeClass('is-invalid');

            if (val && (val < minDate || val > maxDate)) {
                $('#attendance_date').addClass('is-invalid');
                $('#attendance_date_error').text('Date must be between ' + minDate + ' and ' + maxDate + '.');
            }
            syncDateNavButtons();
        });

        $(document).on('change', '.worker-select', function() {
            $(this).removeClass('is-invalid');
            syncWorkerDropdowns();
        });

        $(document).on('change', '.status-select', function() {
            $(this).removeClass('is-invalid');
            let units = $(this).find('option:selected').data('units') || '0.0';
            let $rowDiv = $(this).closest('.attendance-row');
            if ($rowDiv.length) $rowDiv.find('.day-units-preview').val(units);
            let $regRow = $(this).closest('.at-reg-row');
            if ($regRow.length) $regRow.find('.day-units-badge').text(units + ' d');
        });

        $('#addRowBtn').on('click', function() {
            rowIndex++;
            let newRow = `
                <div class="attendance-row at-selected-row row g-3 align-items-center mx-0">
                    <div class="col-md-4">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][user_id]" id="specific_worker_${rowIndex}" class="form-select worker-select selected-mode-input" required>
                                ${workerOptions}
                            </select>
                            <label class="form-label-joint" for="specific_worker_${rowIndex}">Worker / Admin*</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][attendance_code]" id="specific_status_${rowIndex}" class="form-select status-select selected-mode-input" required>
                                ${statusOptions}
                            </select>
                            <label class="form-label-joint" for="specific_status_${rowIndex}">Status*</label>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="input-floating-wrap">
                            <input type="text" id="specific_days_${rowIndex}" class="form-control text-center fw-bold day-units-preview" value="1.0" placeholder=" " readonly tabindex="-1">
                            <label class="form-label-joint" for="specific_days_${rowIndex}">Days</label>
                        </div>
                    </div>
                    <div class="col-md-3 specific-note-col">
                        <div class="input-floating-wrap">
                            <input type="text" id="specific_note_${rowIndex}" class="form-control selected-mode-input" name="entries[${rowIndex}][remarks]" maxlength="255" placeholder=" ">
                            <label class="form-label-joint" for="specific_note_${rowIndex}">Note</label>
                        </div>
                    </div>
                    <div class="col-md-1 text-center specific-remove-col">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:32px; height:32px; display:inline-flex; align-items:center; justify-content:center;">
                            <i class="bi bi-trash" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>`;
            $('#attendanceRowsContainer').append(newRow);
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });

        $(document).on('click', '.removeRowBtn', function() {
            $(this).closest('.attendance-row').remove();
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });

        $('#addAttendanceForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            const selectedDate = $('#attendance_date').val();
            if ($('input[name="entry_mode"]:checked').val() === 'all' && !$('#allWorkersList .all-worker-row').length) {
                formValidation.formError(form, 'Worker / Admin is required. Add an eligible worker or switch to Specific.');
                return;
            }

            const btn = $('#saveBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('at.attendance.store') }}",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('at.attendance.index') }}?date=" + encodeURIComponent(selectedDate);
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i> Save Attendance');
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-check-circle-fill me-1"></i> Save Attendance');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error saving attendance.');
                }
            });
        });

        $('#clearBtn').on('click', function() {
            activeStatusFilter = null;
            $('.at-dock-filter').removeClass('active-filter');
            $('#addAttendanceForm')[0].reset();
            $('#attendance_date').val(maxDate);
            $('#project_id').val('');
            $('#mode_all_workers').prop('checked', true);
            $('#quickWorkerSearch').val('');
            $('#allWorkersList .all-worker-row').show().attr('data-tone', 'success');
            $('#allWorkersList .day-units-badge').text('1.0 d');
            $('#allWorkersList .at-status-btn').removeClass('active');
            $('#allWorkersList .at-status-btn[data-code="1"]').addClass('active');
            $('#allWorkersList .note-input-wrap').hide();
            $('#allWorkersList .toggleNoteBtn').removeClass('has-note');

            $('.attendance-row:not(:first)').remove();
            $('.day-units-preview').val('1.0');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            syncDateNavButtons();
            toggleRemoveButtons();
            switchEntryMode('all');
            updateLiveSummary();
            applyRowFilters();
        });
    });
</script>
@endsection