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
        padding: 0 0 12px 0;
        overflow: hidden;
    }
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
    }
    .at-today-btn:hover:not(:disabled) {
        background: #c7d2fe;
    }
    .at-today-btn:disabled {
        background: #f1f5f9;
        color: #94a3b8;
        cursor: default;
    }

    /* Inline Navbar Search */
    .at-nav-search {
        position: relative;
        width: 195px;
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

    /* Quick Status Filter Chips */
    .at-chip-group {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
    }
    .at-filter-chip {
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 700;
        padding: 4px 11px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
        line-height: 1.2;
    }
    .at-filter-chip:hover {
        border-color: #94a3b8;
        background: #f1f5f9;
    }
    .at-filter-chip.active[data-tone="all"] { background: #1d3557; border-color: #1d3557; color: #ffffff; }
    .at-filter-chip.active[data-tone="success"] { background: #198754; border-color: #198754; color: #ffffff; }
    .at-filter-chip.active[data-tone="warning"] { background: #f59e0b; border-color: #f59e0b; color: #111827; }
    .at-filter-chip.active[data-tone="danger"] { background: #dc3545; border-color: #dc3545; color: #ffffff; }
    .at-filter-chip.active[data-tone="info"] { background: #0d6efd; border-color: #0d6efd; color: #ffffff; }

    /* Hide default DataTables top buttons & search */
    #attendanceTable_wrapper .dt-buttons,
    #attendanceTable_wrapper .dataTables_filter {
        display: none !important;
    }

    /* Clean Edge-to-Edge Table Polish */
    #attendanceTable {
        margin-top: 0 !important;
    }
    #attendanceTable thead th {
        background-color: #f8fafc;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    #attendanceTable tbody td {
        padding: 11px 14px;
        font-size: 0.85rem;
        border-bottom: 1px solid #f1f5f9;
    }
    #attendanceTable tbody tr:hover {
        background-color: #f8fafc;
    }
    #attendanceTable_wrapper .dataTables_info {
        font-size: 0.78rem;
        color: #64748b;
        padding: 12px 16px 0 16px;
    }
    #attendanceTable_wrapper .dataTables_paginate {
        padding: 8px 16px 0 16px;
    }
    #attendanceTable_wrapper .page-link {
        border-radius: 8px !important;
        margin: 0 2px;
        font-size: 0.78rem;
        font-weight: 600;
    }

    /* Dark Mode Support */
    [data-theme="dark"] .at-slim-bar,
    [data-theme="dark"] .at-table-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .at-date-group,
    [data-theme="dark"] .at-nav-search input {
        background: rgba(255, 255, 255, 0.05);
        border-color: rgba(255, 255, 255, 0.15);
        color: #f1f5f9;
    }
    [data-theme="dark"] .at-date-nav-btn,
    [data-theme="dark"] .at-export-group .btn {
        background: rgba(255, 255, 255, 0.08);
        border-color: rgba(255, 255, 255, 0.16);
        color: #f1f5f9;
    }
    [data-theme="dark"] .at-filter-chip {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.18);
        color: #e2e8f0;
    }
    [data-theme="dark"] #attendanceTable thead th {
        background-color: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] #attendanceTable tbody td {
        border-color: rgba(255, 255, 255, 0.08);
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar (Title + Date + Search + Excel/PDF + Monthly + Take Attendance) -->
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <!-- Left: Title & Date Switcher -->
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h1 class="view-page-title mb-0">
                            <i class="bi bi-list-check text-primary me-1"></i>Daily List
                        </h1>

                        <div class="at-date-group" title="Select date (last 30 days)">
                            <button type="button" class="at-date-nav-btn" id="prevDateBtn" title="Previous Day">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <input
                                type="date"
                                class="form-control no-type-date"
                                id="filter_attendance_date"
                                value="{{ $selectedDate }}"
                                min="{{ $minDate }}"
                                max="{{ $maxDate }}"
                                required>
                            <button type="button" class="at-date-nav-btn" id="nextDateBtn" title="Next Day">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                            <button type="button" class="at-today-btn" id="todayDateBtn" title="Go to Today">
                                Today
                            </button>
                        </div>
                    </div>

                    <!-- Right: Search + Excel/PDF + Monthly Sheet + Take Attendance -->
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTableSearch" placeholder="Search worker..." aria-label="Search workers">
                            </div>

                            <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export">
                                <button type="button" class="btn" id="customExcelBtn" title="Download Excel">
                                    <i class="bi bi-file-earmark-excel text-success"></i>
                                    <span class="d-none d-xl-inline">Excel</span>
                                </button>
                                <button type="button" class="btn" id="customPdfBtn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    <span class="d-none d-xl-inline">PDF</span>
                                </button>
                            </div>
                            <div class="dropdown flex-shrink-0">
                                <button type="button" class="btn card-edge-filter-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Filter attendance" title="Filter attendance">
                                    <i class="bi bi-funnel-fill" aria-hidden="true"></i>
                                </button>
                                <div class="dropdown-menu dropdown-menu-end p-3">
                                    <select class="form-select form-select-sm mb-2" id="projectFilter">
                                        <option value="">All Sites</option>
                                        <option value="none">General / Unassigned</option>
                                        @foreach(($projects ?? collect()) as $project)
                                            <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                        @endforeach
                                    </select>

                                    <select class="form-select form-select-sm mb-2" id="roleFilter">
                                        <option value="">All Roles</option>
                                        <option value="2">Admin</option>
                                        <option value="3">Worker</option>
                                    </select>

                                    <button type="button" class="btn btn-outline-secondary btn-sm px-2" id="resetFiltersBtn" title="Reset Filters" style="border-radius: 8px; font-size: 0.76rem; display: none;">
                                        <i class="bi bi-x-circle me-1"></i>Clear
                                    </button>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('at.report.monthly') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-calendar3 me-1"></i>Monthly Sheet
                        </a>

                        <a href="{{ route('at.attendance.create') }}" class="btn view-page-action">
                            <i class="bi bi-plus-circle-fill me-1"></i>Take Attendance
                        </a>
                    </div>
                </div>
            </header>

            <!-- Row 2: Quick Status Chips + Site & Role Filters -->
            <div class="at-slim-bar shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="text-muted fw-bold" style="font-size: 0.72rem; text-transform: uppercase;">Status:</span>

                        <!-- Hidden Select (keeps exact JS & PDF export compatibility) -->
                        <select class="d-none" id="statusFilter">
                            <option value="">All Statuses</option>
                            @if(isset($statusMeta))
                                @foreach($statusMeta as $code => $meta)
                                    <option value="{{ $code }}">{{ $meta['label'] }}</option>
                                @endforeach
                            @endif
                        </select>

                        <div class="at-chip-group" id="statusChipGroup">
                            <button type="button" class="at-filter-chip active" data-code="" data-tone="all">All</button>
                            @if(isset($statusMeta))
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
                                        class="at-filter-chip"
                                        data-code="{{ $code }}"
                                        data-tone="{{ $tone }}"
                                        title="{{ $meta['label'] }}">
                                        {{ $shortText }}
                                    </button>
                                @endforeach
                            @endif
                        </div>
                    </div>

                </div>
            </div>

            <!-- Row 3: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft at-table-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Worker Name</th>
                                <th>Site</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-center">Days</th>
                                <th>Marked By</th>
                                <th>Note</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAttendanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px;">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Delete Entry?</h5>
                <p class="text-muted small mb-3">This attendance entry will be deleted permanently.</p>
                <input type="hidden" id="delete_attendance_id">
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3 fw-semibold" id="confirmDeleteAttendanceBtn" style="border-radius: 8px;">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let attendanceTable;

    $(document).ready(function() {
        const minDate = "{{ $minDate }}";
        const maxDate = "{{ $maxDate }}";
        const createUrl = "{{ route('at.attendance.create') }}";

        function getSelectedAttendanceDate() {
            let val = $('#filter_attendance_date').val();
            if (!val || val < minDate || val > maxDate) {
                val = maxDate;
                $('#filter_attendance_date').val(val);
            }
            return val;
        }

        function formatLocalDate(dateObj) {
            const y = dateObj.getFullYear();
            const m = String(dateObj.getMonth() + 1).padStart(2, '0');
            const d = String(dateObj.getDate()).padStart(2, '0');
            return `${y}-${m}-${d}`;
        }

        function syncDateNavButtons() {
            const currentVal = getSelectedAttendanceDate();
            $('#prevDateBtn').prop('disabled', currentVal <= minDate);
            $('#nextDateBtn').prop('disabled', currentVal >= maxDate);
            $('#todayDateBtn').prop('disabled', currentVal === maxDate);
        }

        function syncClearButton() {
            const hasActive = ($('#projectFilter').val() !== '') ||
                ($('#statusFilter').val() !== '') ||
                ($('#roleFilter').val() !== '') ||
                ($('#customTableSearch').val().trim() !== '');
            $('#resetFiltersBtn').toggle(hasActive);
        }

        function shiftAttendanceDate(deltaDays) {
            const currentVal = getSelectedAttendanceDate();
            const parts = currentVal.split('-').map(Number);
            const dt = new Date(parts[0], parts[1] - 1, parts[2] + deltaDays);
            const nextStr = formatLocalDate(dt);

            if (nextStr < minDate) {
                if (typeof showAlert === 'function') {
                    showAlert('warning', 'You can only view dates from ' + minDate + ' onwards.');
                }
                syncDateNavButtons();
                return;
            }

            if (nextStr > maxDate) {
                if (typeof showAlert === 'function') {
                    showAlert('warning', 'Future dates beyond ' + maxDate + ' are not allowed.');
                }
                syncDateNavButtons();
                return;
            }

            $('#filter_attendance_date').val(nextStr).trigger('change');
        }

        syncDateNavButtons();
        syncClearButton();

        attendanceTable = $('#attendanceTable').DataTable({
            processing: true,
            serverSide: true,
            language: {
                emptyTable: `
                    <div class="py-4 text-center">
                        <i class="bi bi-calendar-x text-muted d-block mb-2" style="font-size: 28px;"></i>
                        <div class="fw-bold text-dark mb-1">No attendance marked for this date</div>
                        <a href="${createUrl}" class="btn btn-sm px-3 mt-2 fw-semibold" style="background-color: #1d3557; color: #fff; border-radius: 8px;">
                            <i class="bi bi-plus-lg me-1"></i>Take Attendance
                        </a>
                    </div>`,
                zeroRecords: `
                    <div class="py-3 text-center text-muted">
                        No matching workers found for your filters.
                    </div>`
            },
            ajax: {
                url: "{{ route('at.attendance.datatable') }}",
                data: function(d) {
                    d.attendance_date = getSelectedAttendanceDate();
                    d.project_id = $('#projectFilter').val();
                    d.attendance_code = $('#statusFilter').val();
                    d.role = $('#roleFilter').val();
                }
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6],
                    format: {
                        body: function(data) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [
                { data: 'employee_name', name: 'emp.first_name' },
                { data: 'project_name', name: 'proj.project_name' },
                { data: 'formatted_date', name: 'at_attendances.attendance_date' },
                { data: 'status_badge', name: 'at_attendances.attendance_code' },
                { data: 'day_units_col', name: 'at_attendances.day_units', className: 'text-center' },
                { data: 'marked_by_name', name: 'marker.first_name' },
                { data: 'remarks', name: 'at_attendances.remarks' },
                { data: 'action', name: 'action', orderable: false, searchable: false, className: 'text-center' }
            ]
        });

        // Custom Navbar Search -> DataTable Search
        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            syncClearButton();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                attendanceTable.search(val).draw();
            }, 250);
        });

        // Custom Navbar Excel & PDF Triggers
        $('#customExcelBtn').on('click', function() {
            attendanceTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            let date = getSelectedAttendanceDate();
            let projectId = $('#projectFilter').val();
            let statusCode = $('#statusFilter').val();
            let role = $('#roleFilter').val();
            let url = "{{ route('at.attendance.export.pdf') }}?date=" + encodeURIComponent(date);

            if (projectId !== '' && projectId !== null) url += "&project_id=" + encodeURIComponent(projectId);
            if (statusCode !== '' && statusCode !== null) url += "&attendance_code=" + encodeURIComponent(statusCode);
            if (role !== '' && role !== null) url += "&role=" + encodeURIComponent(role);

            window.location.href = url;
        });

        // 1-Click Status Chip Handler
        $(document).on('click', '.at-filter-chip', function() {
            const code = $(this).data('code');
            $('.at-filter-chip').removeClass('active');
            $(this).addClass('active');
            $('#statusFilter').val(String(code)).trigger('change');
        });

        // Reset Filters Handler
        $('#resetFiltersBtn').on('click', function() {
            $('#projectFilter').val('');
            $('#roleFilter').val('');
            $('#statusFilter').val('');
            $('#customTableSearch').val('');
            $('.at-filter-chip').removeClass('active');
            $('.at-filter-chip[data-code=""]').addClass('active');
            syncClearButton();
            attendanceTable.search('').ajax.reload();
        });

        // Previous / Next / Today Handlers
        $('#prevDateBtn').on('click', function() { shiftAttendanceDate(-1); });
        $('#nextDateBtn').on('click', function() { shiftAttendanceDate(1); });
        $('#todayDateBtn').on('click', function() {
            $('#filter_attendance_date').val(maxDate).trigger('change');
        });

        // Reload Table when Project, Status, or Role Filter changes
        $('#projectFilter, #statusFilter, #roleFilter').on('change', function() {
            syncClearButton();
            attendanceTable.ajax.reload();
        });

        // Date filter change (past 30 days to today)
        $('#filter_attendance_date').on('change', function() {
            let val = $(this).val();
            if (val < minDate || val > maxDate) {
                if (typeof showAlert === 'function') {
                    showAlert('warning', 'You can only select dates from the last 30 days up to today.');
                }
                $(this).val(maxDate);
            }
            syncDateNavButtons();
            attendanceTable.ajax.reload();
        });

        // 1. Open Delete Modal
        $(document).on('click', '.deleteAttendanceBtn', function() {
            $('#delete_attendance_id').val($(this).data('id'));
            $('#deleteAttendanceModal').modal('show');
        });

        // 2. Confirm Delete AJAX Request
        $('#confirmDeleteAttendanceBtn').on('click', function() {
            let id = $('#delete_attendance_id').val();
            let btn = $(this);

            btn.prop('disabled', true).text('Deleting...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ url('at/attendance/delete') }}/" + id,
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    $('#deleteAttendanceModal').modal('hide');

                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        attendanceTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(document.getElementById('attendanceTable').closest('.card-soft'), response.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    formValidation.requestError(document.getElementById('deleteAttendanceModal'), xhr, 'Error deleting attendance.');
                }
            });
        });
    });
</script>
@endsection