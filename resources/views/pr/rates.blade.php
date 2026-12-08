@extends('pr.layouts.app')

@section('content')
<section class="section">
    <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="view-page-title mb-0"><i class="bi bi-cash-stack text-primary me-1" aria-hidden="true"></i>Wage Rates</h1>
        <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
            <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                <div class="card-edge-filter-wrap">
                    <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Wage Rates">
                        <i class="bi bi-funnel-fill fs-5"></i>
                    </button>
                    <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 250px;">
                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Role:</label>
                        <select class="form-select mb-2" id="roleFilter">
                            <option value="">All Roles</option>
                            <option value="2">Admin</option>
                            <option value="3">Worker / Employee</option>
                        </select>

                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Rate Status:</label>
                        <select class="form-select" id="rateStatusFilter">
                            <option value="">All Staff</option>
                            <option value="set">Rate Configured (&gt; 0)</option>
                            <option value="unset">Not Set (0)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- Top Summary Strip -->
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card-soft p-3 bg-white shadow-sm d-flex align-items-center justify-content-between" style="border-radius: 12px;">
                <div>
                    <small class="text-muted text-uppercase fw-bold d-block">Eligible Staff</small>
                    <h5 class="fw-bold text-dark mb-0">{{ number_format($totalStaff ?? 0) }}</h5>
                </div>
                <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-2">Active</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-soft p-3 bg-white shadow-sm d-flex align-items-center justify-content-between" style="border-radius: 12px;">
                <div>
                    <small class="text-muted text-uppercase fw-bold d-block">Rates Configured</small>
                    <h5 class="fw-bold text-success mb-0" id="ratedCountText">{{ number_format($ratedCount ?? 0) }}</h5>
                </div>
                <span class="badge bg-success-subtle text-success fs-6 px-3 py-2">Ready</span>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card-soft p-3 bg-white shadow-sm d-flex align-items-center justify-content-between" style="border-radius: 12px;">
                <div>
                    <small class="text-muted text-uppercase fw-bold d-block">Zero / Pending Rate</small>
                    <h5 class="fw-bold text-warning mb-0" id="unratedCountText">{{ number_format($unratedCount ?? 0) }}</h5>
                </div>
                <span class="badge bg-warning-subtle text-warning fs-6 px-3 py-2">0</span>
            </div>
        </div>
    </div>

    <!-- Main DataTable Card -->
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft datatable-card shadow-sm position-relative">

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="wageRatesTable">
                        <thead>
                            <tr>
                                <th>Employee / Staff</th>
                                <th>Designation &amp; Department</th>
                                <th class="text-center">Rate Status</th>
                                <th class="text-end">Daily Wage Rate</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- 1. Edit Wage Rate Modal -->
<div class="modal fade" id="editRateModal" tabindex="-1" aria-labelledby="editRateModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form id="editRateForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="editRateModalTitle">Update Daily Wage</h5>
                        <p class="text-muted small mb-0" id="rateStaffSubtitle">Staff Member</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">

                    <input type="hidden" id="rate_user_id">

                    <div class="input-floating-wrap mb-3">
                        <input
                            type="number"
                            step="1"
                            min="1"
                            max="999999"
                            class="form-control"
                            id="current_wage_input"
                            name="current_wage"
                            placeholder=" "
                            required>
                        <label class="form-label-joint">Daily Wage Rate (₹)</label>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveRateBtn">Save Rate</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Daily Wage Audit Logs Modal -->
<div class="modal fade" id="wageHistoryModal" tabindex="-1" aria-labelledby="wageHistoryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="wageHistoryModalTitle">
                        <i class="bi bi-clock-history me-1 text-info"></i> Daily Wage Audit Logs
                    </h5>
                    <small class="text-muted" id="wageHistoryStaffName"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead>
                            <tr class="table-light">
                                <th>Old Wage</th>
                                <th>New Wage</th>
                                <th>Changed By</th>
                                <th>Date &amp; Time</th>
                            </tr>
                        </thead>
                        <tbody id="wageHistoryTableBody">
                            <!-- Loaded dynamically via AJAX -->
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let wageRatesTable;

    function escapeHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    $(document).ready(function() {
        function syncFilterActiveState() {
            const hasFilter = ($('#roleFilter').val() !== '' && $('#roleFilter').val() !== null) ||
                ($('#rateStatusFilter').val() !== '' && $('#rateStatusFilter').val() !== null);
            $('#customFilterToggleBtn').toggleClass('active', hasFilter);
        }

        wageRatesTable = $('#wageRatesTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('pr.rates.datatable') }}",
                data: function(d) {
                    d.role = $('#roleFilter').val();
                    d.rate_status = $('#rateStatusFilter').val();
                }
            },
            dom: 'Bfrtip',
            initComplete: function () {
               const table = this.api();
               const search = $(table.table().container()).find('.dataTables_filter');
               const exports = table.buttons().container();
               exports.find('.buttons-excel').prepend('<i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>');
               exports.find('.buttons-pdf').prepend('<i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>');
               $('#viewPageActions .view-page-tools').prepend(search, exports);
            },
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3],
                    format: {
                        body: function(data) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columnDefs: [{
                targets: [2, 4],
                className: 'text-center'
            }, {
                targets: [3],
                className: 'text-end'
            }],
            columns: [{
                    data: 'staff_name',
                    name: 'first_name'
                },
                {
                    data: 'designation_dept',
                    name: 'designation'
                },
                {
                    data: 'rate_badge',
                    name: 'current_wage',
                    orderable: false
                },
                {
                    data: 'current_wage_formatted',
                    name: 'current_wage'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false
                }
            ]
        });

        // Edge Filter Toggle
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

        $('#roleFilter, #rateStatusFilter').on('change', function() {
            syncFilterActiveState();
            wageRatesTable.ajax.reload();
        });

        // Open Edit Rate Modal
        $(document).on('click', '.editRateBtn', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const code = $(this).data('code');
            const currentVal = parseInt($(this).data('rate'), 10) || 0;

            $('#rate_user_id').val(id);
            $('#rateStaffSubtitle').text(code ? `${name} (${code})` : name);
            $('#current_wage_input').val(currentVal >= 1 ? currentVal : 1);
            $('#editRateModal').modal('show');
        });

        // Submit Edit Rate AJAX
        $('#editRateForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            const id = $('#rate_user_id').val();
            const wage = parseInt($('#current_wage_input').val(), 10);

            if (isNaN(wage) || wage < 1) {
                formValidation.fieldError(document.getElementById('current_wage_input'), 'Daily wage rate must be at least ₹1.');
                return;
            }

            const btn = $('#saveRateBtn');
            btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "{{ url('pr/rates/update') }}/" + id,
                type: 'POST',
                data: {
                    _method: 'PUT',
                    _token: "{{ csrf_token() }}",
                    current_wage: wage
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Rate');
                    $('#editRateModal').modal('hide');

                    if (response.status === 'success') {
                        if (typeof response.rated_count !== 'undefined') {
                            $('#ratedCountText').text(Number(response.rated_count).toLocaleString());
                        }
                        if (typeof response.unrated_count !== 'undefined') {
                            $('#unratedCountText').text(Number(response.unrated_count).toLocaleString());
                        }
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        wageRatesTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(form, response.message || 'Unable to update rate.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Rate');
                    formValidation.requestError(form, xhr, 'Error updating wage rate.');
                }
            });
        });

        // Open Daily Wage Audit Logs Modal via AJAX
        $(document).on('click', '.viewWageHistoryBtn', function() {
            const userId = $(this).data('userid');
            const staffName = $(this).data('name') || '';
            $('#wageHistoryStaffName').text(staffName ? `Staff: ${staffName}` : '');
            $('#wageHistoryTableBody').html('<tr><td colspan="4" class="text-center py-3"><div class="spinner-border spinner-border-sm text-info"></div> Loading history...</td></tr>');

            $.ajax({
                url: "{{ route('pr.rates.logs.get') }}",
                type: 'GET',
                data: {
                    user_id: userId
                },
                success: function(response) {
                    if (response.status === 'success') {
                        const logs = response.logs || [];
                        let rows = '';

                        if (logs.length > 0) {
                            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                            logs.forEach(function(log) {
                                const adminName = log.admin ?
                                    ((log.admin.first_name || '') + ' ' + (log.admin.last_name || '')).trim() || 'Admin' :
                                    'System / Admin';

                                const d = new Date(log.created_at);
                                const hasValidDate = !isNaN(d.getTime());
                                const formattedDate = hasValidDate ?
                                    `${String(d.getDate()).padStart(2, '0')}-${months[d.getMonth()] || ''}-${d.getFullYear()} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}` :
                                    (log.created_at || '-');

                                rows += `<tr>
                                    <td><span class="text-danger fw-semibold">₹ ${parseFloat(log.old_wage || 0).toFixed(0)}</span></td>
                                    <td><span class="text-success fw-semibold">₹ ${parseFloat(log.new_wage || 0).toFixed(0)}</span></td>
                                    <td>${escapeHtml(adminName)}</td>
                                    <td><small class="text-muted">${escapeHtml(formattedDate)}</small></td>
                                </tr>`;
                            });
                        } else {
                            rows = '<tr><td colspan="4" class="text-center text-muted py-3">No wage history logs found.</td></tr>';
                        }

                        $('#wageHistoryTableBody').html(rows);
                    } else {
                        $('#wageHistoryTableBody').html('<tr><td colspan="4" class="text-center text-danger py-3">' + escapeHtml(response.message || 'Unable to load wage history.') + '</td></tr>');
                    }
                },
                error: function() {
                    $('#wageHistoryTableBody').html('<tr><td colspan="4" class="text-center text-danger py-3">Failed to load wage history.</td></tr>');
                }
            });
        });
    });
</script>
@endsection
