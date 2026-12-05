@extends('at.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <!-- Card Edge Filter -->
                <div class="card-edge-filter-wrap">
                    <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Attendance">
                        <i class="bi bi-funnel-fill fs-5"></i>
                    </button>
                    <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 270px;">
                        <label class="form-label small fw-semibold text-muted mb-1">Attendance Date (Last 30 Days):</label>
                        <div class="d-flex align-items-center gap-1 mb-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm px-2" id="prevDateBtn" title="Previous Day">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            <input
                                type="date"
                                class="form-control form-control-sm no-type-date"
                                id="filter_attendance_date"
                                value="{{ $selectedDate }}"
                                min="{{ $minDate }}"
                                max="{{ $maxDate }}"
                                required>
                            <button type="button" class="btn btn-outline-secondary btn-sm px-2" id="nextDateBtn" title="Next Day">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>

                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Project / Site:</label>
                        <select class="form-select form-select-sm mb-2" id="projectFilter">
                            <option value="">All Projects / Sites</option>
                            <option value="none">Unassigned / General</option>
                            @foreach(($projects ?? collect()) as $project)
                            <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                            @endforeach
                        </select>

                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Status:</label>
                        <select class="form-select form-select-sm mb-2" id="statusFilter">
                            <option value="">All Statuses</option>
                            @if(isset($statusMeta))
                            @foreach($statusMeta as $code => $meta)
                            <option value="{{ $code }}">{{ $meta['label'] }}</option>
                            @endforeach
                            @endif
                        </select>

                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Role:</label>
                        <select class="form-select form-select-sm" id="roleFilter">
                            <option value="">All Roles</option>
                            <option value="2">Admin</option>
                            <option value="3">Worker / Employee</option>
                        </select>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="attendanceTable">
                        <thead>
                            <tr>
                                <th>Employee / Worker</th>
                                <th>Project / Site</th>
                                <th>Date</th>
                                <th>Attendance Status</th>
                                <th class="text-center">Day Units</th>
                                <th>Marked By</th>
                                <th>Remarks / Note</th>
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
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Are you sure?</h5>
                <p class="text-muted small mb-3">This attendance entry will be deleted permanently.</p>
                <input type="hidden" id="delete_attendance_id">
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3" id="confirmDeleteAttendanceBtn">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Page Floating Button -->
<a href="{{ route('at.attendance.create') }}" title="Mark / Add Attendance" class="floating-action-btn">
    <i class="bi bi-plus-lg"></i>
</a>
@endsection

@section('scripts')
<script>
    let attendanceTable;

    $(document).ready(function() {
        const minDate = "{{ $minDate }}";
        const maxDate = "{{ $maxDate }}";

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

        function syncFilterActiveState() {
            const currentDate = getSelectedAttendanceDate();
            const hasFilter = (currentDate !== maxDate) ||
                ($('#projectFilter').val() !== '' && $('#projectFilter').val() !== null) ||
                ($('#statusFilter').val() !== '' && $('#statusFilter').val() !== null) ||
                ($('#roleFilter').val() !== '' && $('#roleFilter').val() !== null);
            $('#customFilterToggleBtn').toggleClass('active', hasFilter);
        }

        syncDateNavButtons();
        syncFilterActiveState();

        attendanceTable = $('#attendanceTable').DataTable({
            processing: true,
            serverSide: true,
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
                            body: function(data, row, column, node) {
                                return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                            }
                        }
                    }
                },
                {
                    text: 'PDF',
                    className: 'buttons-pdf dt-button',
                    action: function() {
                        let date = getSelectedAttendanceDate();
                        let projectId = $('#projectFilter').val();
                        let statusCode = $('#statusFilter').val();
                        let role = $('#roleFilter').val();
                        let url = "{{ route('at.attendance.export.pdf') }}?date=" + encodeURIComponent(date);

                        if (projectId !== '' && projectId !== null) {
                            url += "&project_id=" + encodeURIComponent(projectId);
                        }
                        if (statusCode !== '' && statusCode !== null) {
                            url += "&attendance_code=" + encodeURIComponent(statusCode);
                        }
                        if (role !== '' && role !== null) {
                            url += "&role=" + encodeURIComponent(role);
                        }

                        window.location.href = url;
                    }
                }
            ],
            columns: [{
                    data: 'employee_name',
                    name: 'emp.first_name'
                },
                {
                    data: 'project_name',
                    name: 'proj.project_name'
                },
                {
                    data: 'formatted_date',
                    name: 'at_attendances.attendance_date'
                },
                {
                    data: 'status_badge',
                    name: 'at_attendances.attendance_code'
                },
                {
                    data: 'day_units_col',
                    name: 'at_attendances.day_units',
                    className: 'text-center'
                },
                {
                    data: 'marked_by_name',
                    name: 'marker.first_name'
                },
                {
                    data: 'remarks',
                    name: 'at_attendances.remarks'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                }
            ]
        });

        // Previous / Next Day Handlers
        $('#prevDateBtn').on('click', function() {
            shiftAttendanceDate(-1);
        });

        $('#nextDateBtn').on('click', function() {
            shiftAttendanceDate(1);
        });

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

        // Reload Table when Project, Status, or Role Filter changes
        $('#projectFilter, #statusFilter, #roleFilter').on('change', function() {
            syncFilterActiveState();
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
            syncFilterActiveState();
            attendanceTable.ajax.reload();
        });

        // 1. Open Delete Modal
        $(document).on('click', '.deleteAttendanceBtn', function() {
            let id = $(this).data('id');
            $('#delete_attendance_id').val(id);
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
                        } else {
                            alert(response.message);
                        }
                        attendanceTable.ajax.reload(null, false);
                    } else {
                        if (typeof showAlert === 'function') {
                            showAlert('danger', response.message);
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    $('#deleteAttendanceModal').modal('hide');
                    alert(xhr.responseJSON?.message || 'Error deleting attendance.');
                }
            });
        });
    });
</script>
@endsection