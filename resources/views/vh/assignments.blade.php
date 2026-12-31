@extends('shared.layouts.app')

@section('styles')
<style>
    #assignmentsTable_wrapper .dt-buttons,
    #assignmentsTable_wrapper .dataTables_filter {
        display: none !important;
    }

    .card-edge-filter-btn {
        position: relative;
    }

    .card-edge-filter-btn.has-active-filters {
        background-color: #334e68 !important;
        color: #ffffff !important;
        border-color: #334e68 !important;
    }

    .card-edge-filter-btn .filter-active-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        border-radius: 999px;
        background-color: #dc2626;
        color: #ffffff;
        font-size: 0.65rem;
        font-weight: 700;
        line-height: 17px;
        text-align: center;
        display: none;
        box-shadow: 0 0 0 2px #ffffff;
    }

    .card-edge-filter-btn.has-active-filters .filter-active-badge {
        display: inline-block;
    }

    [data-theme="dark"] .card-edge-filter-btn .filter-active-badge {
        box-shadow: 0 0 0 2px #1e293b;
    }
</style>
@endsection

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0">
                    <i class="bi bi-geo-alt-fill text-primary me-1" aria-hidden="true"></i>Site Assignments
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search vehicle, site, driver..." aria-label="Search site assignments">
                        </div>

                        <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export">
                            <button type="button" class="btn" id="customExcelBtn" title="Download Excel">
                                <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>
                                <span class="d-none d-sm-inline">Excel</span>
                            </button>
                            <button type="button" class="btn" id="customPdfBtn" title="Download PDF">
                                <i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>
                                <span class="d-none d-sm-inline">PDF</span>
                            </button>
                        </div>

                        <div class="card-edge-filter-wrap">
                            <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Assignments" aria-label="Filter Assignments">
                                <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                                <span class="filter-active-badge" id="filterActiveCount">0</span>
                            </button>
                            <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                    <span class="small fw-bold text-dark">Filter Assignments</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="resetAssignmentFiltersBtn" style="font-size: 0.75rem;">
                                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                                    </button>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterVehicleId">Vehicle</label>
                                    <select class="form-select form-select-sm" id="filterVehicleId">
                                        <option value="">All Vehicles</option>
                                        @foreach($vehicles ?? [] as $veh)
                                        <option value="{{ $veh->id }}">{{ $veh->vehicle_number }} ({{ $veh->vehicle_type }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterProjectId">Project Site</label>
                                    <select class="form-select form-select-sm" id="filterProjectId">
                                        <option value="">All Sites</option>
                                        @foreach($projects ?? [] as $proj)
                                        <option value="{{ $proj->id }}">{{ $proj->project_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterStatus">Status</label>
                                    <select class="form-select form-select-sm" id="filterStatus">
                                        <option value="">All Status</option>
                                        <option value="active">Active</option>
                                        <option value="completed">Completed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" title="Assign Vehicle" class="btn view-page-action" id="openAddAssignmentModalBtn">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Assign Vehicle
                    </button>
                </div>
            </header>

            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table id="assignmentsTable" class="table table-hover align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th>Vehicle</th>
                                <th>Project Site</th>
                                <th>Driver / Operator</th>
                                <th>Assignment Period</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 105px;">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add / Edit Assignment Modal -->
<div class="modal fade" id="assignmentModal" tabindex="-1" aria-labelledby="assignmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form id="assignmentForm" novalidate>
                @csrf
                <input type="hidden" id="assignmentId" name="assignment_id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-geo-alt-fill fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="assignmentModalLabel">Assign Vehicle to Site</h5>
                            <small class="text-muted">Update project site, driver/operator, and assignment dates.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="assignmentVehicleId" class="form-label small fw-semibold">Vehicle <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="assignmentVehicleId" name="vehicle_id" required>
                                <option value="">Select Vehicle</option>
                                @foreach($vehicles ?? [] as $veh)
                                <option value="{{ $veh->id }}" data-current-meter="{{ $veh->current_meter }}">
                                    {{ $veh->vehicle_number }} - {{ $veh->vehicle_type }}
                                </option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="vehicle_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignmentStatus" class="form-label small fw-semibold">Status <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="assignmentStatus" name="status" required>
                                <option value="active">Active</option>
                                <option value="completed">Completed</option>
                            </select>
                            <small class="text-danger error mt-1 d-block" id="status_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignmentProjectId" class="form-label small fw-semibold">Project Site</label>
                            <select class="form-select form-select-sm" id="assignmentProjectId" name="project_id">
                                <option value="">Unassigned</option>
                                @foreach($projects ?? [] as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->project_name }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignmentDriverId" class="form-label small fw-semibold">Driver / Operator</label>
                            <select class="form-select form-select-sm" id="assignmentDriverId" name="driver_id">
                                <option value="">Unassigned</option>
                                @foreach($drivers ?? [] as $drv)
                                @php $dName = trim(($drv->first_name ?? '') . ' ' . ($drv->last_name ?? '')); @endphp
                                <option value="{{ $drv->id }}">{{ $drv->employee_code ? '[' . $drv->employee_code . '] ' : '' }}{{ $dName }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="driver_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignedFrom" class="form-label small fw-semibold">Assigned From <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="assignedFrom" name="assigned_from" value="{{ now()->format('Y-m-d') }}" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}" required>
                            <small class="text-danger error mt-1 d-block" id="assigned_from_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignedTo" class="form-label small fw-semibold">Assigned To</label>
                            <input type="date" class="form-control form-control-sm" id="assignedTo" name="assigned_to" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                            <small class="text-danger error mt-1 d-block" id="assigned_to_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignmentStartMeter" class="form-label small fw-semibold">Start Meter</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="assignmentStartMeter" name="start_meter" placeholder="Optional">
                            <small class="text-danger error mt-1 d-block" id="start_meter_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="assignmentEndMeter" class="form-label small fw-semibold">End Meter</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="assignmentEndMeter" name="end_meter" placeholder="Optional">
                            <small class="text-danger error mt-1 d-block" id="end_meter_error"></small>
                        </div>

                        <div class="col-12">
                            <label for="assignmentRemarks" class="form-label small fw-semibold">Remarks</label>
                            <input type="text" class="form-control form-control-sm" id="assignmentRemarks" name="remarks" placeholder="Optional notes">
                            <small class="text-danger error mt-1 d-block" id="remarks_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3" id="saveAssignmentBtn">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAssignmentModal" tabindex="-1" aria-labelledby="deleteAssignmentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteAssignmentModalLabel">Delete Assignment?</h5>
                        <small class="text-muted">This action cannot be undone.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">This assignment record will be deleted permanently.</p>
                <input type="hidden" id="deleteAssignmentId">
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteAssignmentBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('assignmentModal');
        const modal = new bootstrap.Modal(modalEl);
        const deleteModalEl = document.getElementById('deleteAssignmentModal');
        const deleteModal = new bootstrap.Modal(deleteModalEl);
        const form = document.getElementById('assignmentForm');

        function clearFormState() {
            $(form).find('.error').html('');
            $(form).find('.form-control, .form-select').removeClass('is-invalid');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }
        }

        function syncFilterIndicator() {
            const selectors = ['#filterVehicleId', '#filterProjectId', '#filterStatus'];
            let activeCount = 0;

            selectors.forEach(function(selector) {
                const val = $(selector).val();
                if (val !== null && String(val).trim() !== '') {
                    activeCount++;
                    $(selector).addClass('border-primary');
                } else {
                    $(selector).removeClass('border-primary');
                }
            });

            const $btn = $('#customFilterToggleBtn');
            const $badge = $('#filterActiveCount');
            const $resetBtn = $('#resetAssignmentFiltersBtn');

            if (activeCount > 0) {
                $btn.addClass('has-active-filters is-filtered').attr('title', `Filter Assignments (${activeCount} active)`);
                $badge.text(activeCount);
                $resetBtn.removeClass('d-none');
            } else {
                $btn.removeClass('has-active-filters is-filtered').attr('title', 'Filter Assignments');
                $badge.text('0');
                $resetBtn.addClass('d-none');
            }
        }

        function buildPdfExportUrl() {
            const params = new URLSearchParams({
                vehicle_id: $('#filterVehicleId').val() || '',
                project_id: $('#filterProjectId').val() || '',
                status: $('#filterStatus').val() || ''
            });
            return "{{ route('vh.assignments.export.pdf') }}?" + params.toString();
        }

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

        $('#assignmentVehicleId').on('change', function() {
            if ($('#assignmentId').val()) return;
            const curr = $(this).find('option:selected').data('current-meter');
            if (curr !== undefined && curr !== '') {
                $('#assignmentStartMeter').val(curr);
            }
        });

        $(form).find('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            const nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#' + nameAttr + '_error').html('');
            }
        });

        const table = $('#assignmentsTable').DataTable({
            processing: true,
            serverSide: true,
            order: [
                [3, 'desc']
            ],
            ajax: {
                url: "{{ route('vh.assignments.datatable') }}",
                data: function(d) {
                    d.vehicle_id = $('#filterVehicleId').val();
                    d.project_id = $('#filterProjectId').val();
                    d.status = $('#filterStatus').val();
                }
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4],
                    format: {
                        body: function(data) {
                            return data ? String(data).replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'vehicle_col',
                    name: 'vehicle_col'
                },
                {
                    data: 'site_col',
                    name: 'p.project_name'
                },
                {
                    data: 'driver_col',
                    name: 'drv.first_name'
                },
                {
                    data: 'period_col',
                    name: 'vh_assignments.assigned_from'
                },
                {
                    data: 'status_badge',
                    name: 'vh_assignments.status',
                    className: 'text-center'
                },
                {
                    data: 'action',
                    name: 'action',
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                }
            ]
        });

        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                table.search(val).draw();
            }, 250);
        });

        $('#customExcelBtn').on('click', function() {
            table.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = buildPdfExportUrl();
        });

        $('#filterVehicleId, #filterProjectId, #filterStatus').on('change', function() {
            syncFilterIndicator();
            table.ajax.reload();
        });

        $('#resetAssignmentFiltersBtn').on('click', function(e) {
            e.stopPropagation();
            $('#filterVehicleId, #filterProjectId, #filterStatus').val('');
            syncFilterIndicator();
            table.ajax.reload();
        });

        syncFilterIndicator();

        $('#openAddAssignmentModalBtn').on('click', function() {
            form.reset();
            clearFormState();
            $('#assignmentId').val('');
            $('#assignmentModalLabel').text('Assign Vehicle to Site');
            $('#assignmentStatus').val('active');
            $('#assignedFrom').val("{{ now()->format('Y-m-d') }}");
            modal.show();
        });

        $(document).on('click', '.editAssignmentBtn', function() {
            const raw = $(this).attr('data-assignment');
            if (!raw) return;
            const data = JSON.parse(raw);

            form.reset();
            clearFormState();
            $('#assignmentId').val(data.id || '');
            $('#assignmentModalLabel').text('Edit Assignment');
            $('#assignmentVehicleId').val(data.vehicle_id || '');
            $('#assignmentStatus').val(data.status || 'active');
            $('#assignmentProjectId').val(data.project_id || '');
            $('#assignmentDriverId').val(data.driver_id || '');
            $('#assignedFrom').val(data.assigned_from || '');
            $('#assignedTo').val(data.assigned_to || '');
            $('#assignmentStartMeter').val(data.start_meter ?? '');
            $('#assignmentEndMeter').val(data.end_meter ?? '');
            $('#assignmentRemarks').val(data.remarks || '');
            modal.show();
        });

        $(form).on('submit', function(e) {
            e.preventDefault();
            if (typeof formValidation !== 'undefined' && typeof formValidation.validate === 'function') {
                if (!formValidation.validate(form)) return;
            }

            const id = $('#assignmentId').val();
            const url = id ?
                "{{ url('vh/assignments') }}/" + encodeURIComponent(id) :
                "{{ route('vh.assignments.store') }}";
            const method = id ? 'PUT' : 'POST';
            const btn = $('#saveAssignmentBtn');
            const originalText = btn.text();

            btn.prop('disabled', true).text('Saving...');
            $(form).find('.error').html('');
            $(form).find('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: url,
                method: method,
                data: $(form).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).text(originalText);
                    modal.hide();
                    table.ajax.reload(null, false);
                    if (typeof window.showAlert === 'function') {
                        window.showAlert(res.status || 'success', res.message || 'Assignment saved.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text(originalText);
                    if (typeof formValidation !== 'undefined' && typeof formValidation.requestError === 'function') {
                        formValidation.requestError(form, xhr, 'Validation failed. Please check inputs.');
                    } else if (typeof window.showAlert === 'function') {
                        window.showAlert('error', xhr.responseJSON?.message || 'Validation failed.');
                    }
                }
            });
        });

        $(document).on('click', '.deleteAssignmentBtn', function() {
            $('#deleteAssignmentId').val($(this).data('id'));
            deleteModal.show();
        });

        $('#confirmDeleteAssignmentBtn').on('click', function() {
            const id = $('#deleteAssignmentId').val();
            const btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('vh/assignments') }}/" + encodeURIComponent(id),
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    deleteModal.hide();
                    table.ajax.reload(null, false);
                    if (typeof window.showAlert === 'function') {
                        window.showAlert(res.status || 'success', res.message || 'Assignment deleted.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof window.showAlert === 'function') {
                        window.showAlert('error', xhr.responseJSON?.message || 'Failed to delete assignment.');
                    }
                }
            });
        });
    });
</script>
@endsection