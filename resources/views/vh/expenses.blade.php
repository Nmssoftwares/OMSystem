@extends('shared.layouts.app')

@section('styles')
<style>
    #expensesTable_wrapper .dt-buttons,
    #expensesTable_wrapper .dataTables_filter {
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
            <!-- Unified Top Header -->
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0">
                    <i class="bi bi-wrench-adjustable text-primary me-1" aria-hidden="true"></i>Expenses &amp; Service
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search vehicle, vendor, bill..." aria-label="Search expenses and service">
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

                        <!-- Edge Filter Dropdown -->
                        <div class="card-edge-filter-wrap">
                            <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Expenses" aria-label="Filter Expenses">
                                <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                                <span class="filter-active-badge" id="filterActiveCount">0</span>
                            </button>
                            <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                    <span class="small fw-bold text-dark">Filter Expenses</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="resetExpenseFiltersBtn" style="font-size: 0.75rem;">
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
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterCategory">Category</label>
                                    <select class="form-select form-select-sm" id="filterCategory">
                                        <option value="">All Categories</option>
                                        @foreach($categories ?? [] as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterMonth">Month</label>
                                    <input type="month" class="form-control form-control-sm" id="filterMonth" value="{{ now()->format('Y-m') }}" max="{{ now()->format('Y-m') }}" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" title="Add Expense" class="btn view-page-action" id="openAddExpenseModalBtn">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Expense
                    </button>
                </div>
            </header>

            <!-- Expenses Table -->
            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table id="expensesTable" class="table table-hover align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Vehicle</th>
                                <th>Category &amp; Meter</th>
                                <th>Amount</th>
                                <th>Vendor / Site</th>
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

<!-- Add / Edit Expense Modal -->
<div class="modal fade" id="expenseModal" tabindex="-1" aria-labelledby="expenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form id="expenseForm" novalidate>
                @csrf
                <input type="hidden" id="expenseId" name="expense_id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-wrench-adjustable fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="expenseModalLabel">Add Expense / Service</h5>
                            <small class="text-muted">Record service, repairs, tyres, spare parts, or rent expense.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="expenseVehicleId" class="form-label small fw-semibold">Vehicle <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="expenseVehicleId" name="vehicle_id" required>
                                <option value="">Select Vehicle</option>
                                @foreach($vehicles ?? [] as $veh)
                                <option value="{{ $veh->id }}"
                                    data-current-meter="{{ $veh->current_meter }}"
                                    data-project-id="{{ $veh->project_id ?? '' }}">
                                    {{ $veh->vehicle_number }} - {{ $veh->vehicle_type }}
                                </option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="vehicle_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="expenseDate" class="form-label small fw-semibold">Expense Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="expenseDate" name="expense_date" value="{{ now()->format('Y-m-d') }}" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}" required>
                            <small class="text-danger error mt-1 d-block" id="expense_date_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="expenseCategory" class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="expenseCategory" name="category" required>
                                @foreach($categories ?? [] as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="category_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="expenseAmount" class="form-label small fw-semibold">Amount (&#8377;) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" class="form-control form-control-sm" id="expenseAmount" name="amount" placeholder="0.00" required>
                            <small class="text-danger error mt-1 d-block" id="amount_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="expenseMeterReading" class="form-label small fw-semibold">Meter Reading</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="expenseMeterReading" name="meter_reading" placeholder="Optional">
                            <small class="text-danger error mt-1 d-block" id="meter_reading_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="expenseProjectId" class="form-label small fw-semibold">Project Site</label>
                            <select class="form-select form-select-sm" id="expenseProjectId" name="project_id">
                                <option value="">Unassigned</option>
                                @foreach($projects ?? [] as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->project_name }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="expenseVendorName" class="form-label small fw-semibold">Vendor / Garage</label>
                            <input type="text" class="form-control form-control-sm" id="expenseVendorName" name="vendor_name" placeholder="Optional">
                            <small class="text-danger error mt-1 d-block" id="vendor_name_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="expenseBillNumber" class="form-label small fw-semibold">Bill / Invoice No</label>
                            <input type="text" class="form-control form-control-sm" id="expenseBillNumber" name="bill_number" placeholder="Optional">
                            <small class="text-danger error mt-1 d-block" id="bill_number_error"></small>
                        </div>

                        <div class="col-12">
                            <label for="expenseDescription" class="form-label small fw-semibold">Description / Work Details</label>
                            <input type="text" class="form-control form-control-sm" id="expenseDescription" name="description" placeholder="Optional service or part details">
                            <small class="text-danger error mt-1 d-block" id="description_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3" id="saveExpenseBtn">Save Expense</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteExpenseModal" tabindex="-1" aria-labelledby="deleteExpenseModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteExpenseModalLabel">Delete Expense Entry?</h5>
                        <small class="text-muted">This action cannot be undone.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">This expense record will be deleted permanently.</p>
                <input type="hidden" id="deleteExpenseId">
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteExpenseBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('expenseModal');
        const modal = new bootstrap.Modal(modalEl);
        const deleteModalEl = document.getElementById('deleteExpenseModal');
        const deleteModal = new bootstrap.Modal(deleteModalEl);
        const form = document.getElementById('expenseForm');

        function clearFormState() {
            $(form).find('.error').html('');
            $(form).find('.form-control, .form-select').removeClass('is-invalid');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }
        }

        function syncFilterIndicator() {
            const selectors = ['#filterVehicleId', '#filterCategory', '#filterMonth'];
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
            const $resetBtn = $('#resetExpenseFiltersBtn');

            if (activeCount > 0) {
                $btn.addClass('has-active-filters is-filtered').attr('title', `Filter Expenses (${activeCount} active)`);
                $badge.text(activeCount);
                $resetBtn.removeClass('d-none');
            } else {
                $btn.removeClass('has-active-filters is-filtered').attr('title', 'Filter Expenses');
                $badge.text('0');
                $resetBtn.addClass('d-none');
            }
        }

        function buildPdfExportUrl() {
            const params = new URLSearchParams({
                vehicle_id: $('#filterVehicleId').val() || '',
                category: $('#filterCategory').val() || '',
                month: $('#filterMonth').val() || ''
            });
            return "{{ route('vh.expenses.export.pdf') }}?" + params.toString();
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

        $('#expenseVehicleId').on('change', function() {
            if ($('#expenseId').val()) return;
            const $opt = $(this).find('option:selected');
            const projId = $opt.data('project-id');
            if (projId && !$('#expenseProjectId').val()) {
                $('#expenseProjectId').val(projId);
            }
        });

        $(form).find('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            const nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#' + nameAttr + '_error').html('');
            }
        });

        const table = $('#expensesTable').DataTable({
            processing: true,
            serverSide: true,
            order: [
                [0, 'desc']
            ],
            ajax: {
                url: "{{ route('vh.expenses.datatable') }}",
                data: function(d) {
                    d.vehicle_id = $('#filterVehicleId').val();
                    d.category = $('#filterCategory').val();
                    d.month = $('#filterMonth').val();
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
                    data: 'date_formatted',
                    name: 'vh_expenses.expense_date'
                },
                {
                    data: 'vehicle_col',
                    name: 'vehicle_col'
                },
                {
                    data: 'category_badge',
                    name: 'vh_expenses.category'
                },
                {
                    data: 'amount_formatted',
                    name: 'vh_expenses.amount'
                },
                {
                    data: 'vendor_site_col',
                    name: 'vh_expenses.vendor_name'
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

        $('#filterVehicleId, #filterCategory, #filterMonth').on('change', function() {
            syncFilterIndicator();
            table.ajax.reload();
        });

        $('#resetExpenseFiltersBtn').on('click', function(e) {
            e.stopPropagation();
            $('#filterVehicleId, #filterCategory, #filterMonth').val('');
            syncFilterIndicator();
            table.ajax.reload();
        });

        syncFilterIndicator();

        $('#openAddExpenseModalBtn').on('click', function() {
            form.reset();
            clearFormState();
            $('#expenseId').val('');
            $('#expenseModalLabel').text('Add Expense / Service');
            $('#expenseDate').val("{{ now()->format('Y-m-d') }}");
            $('#expenseCategory').val('service');
            modal.show();
        });

        $(document).on('click', '.editExpenseBtn', function() {
            const raw = $(this).attr('data-expense');
            if (!raw) return;
            const data = JSON.parse(raw);

            form.reset();
            clearFormState();
            $('#expenseId').val(data.id || '');
            $('#expenseModalLabel').text('Edit Expense / Service');
            $('#expenseVehicleId').val(data.vehicle_id || '');
            $('#expenseDate').val(data.expense_date || '');
            $('#expenseCategory').val(data.category || 'service');
            $('#expenseAmount').val(data.amount ?? '');
            $('#expenseMeterReading').val(data.meter_reading ?? '');
            $('#expenseProjectId').val(data.project_id || '');
            $('#expenseVendorName').val(data.vendor_name || '');
            $('#expenseBillNumber').val(data.bill_number || '');
            $('#expenseDescription').val(data.description || '');
            modal.show();
        });

        $(form).on('submit', function(e) {
            e.preventDefault();
            if (typeof formValidation !== 'undefined' && typeof formValidation.validate === 'function') {
                if (!formValidation.validate(form)) return;
            }

            const id = $('#expenseId').val();
            const url = id ?
                "{{ url('vh/expenses') }}/" + encodeURIComponent(id) :
                "{{ route('vh.expenses.store') }}";
            const method = id ? 'PUT' : 'POST';
            const btn = $('#saveExpenseBtn');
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
                        window.showAlert(res.status || 'success', res.message || 'Expense saved.');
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

        $(document).on('click', '.deleteExpenseBtn', function() {
            $('#deleteExpenseId').val($(this).data('id'));
            deleteModal.show();
        });

        $('#confirmDeleteExpenseBtn').on('click', function() {
            const id = $('#deleteExpenseId').val();
            const btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('vh/expenses') }}/" + encodeURIComponent(id),
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    deleteModal.hide();
                    table.ajax.reload(null, false);
                    if (typeof window.showAlert === 'function') {
                        window.showAlert(res.status || 'success', res.message || 'Expense deleted.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof window.showAlert === 'function') {
                        window.showAlert('error', xhr.responseJSON?.message || 'Failed to delete expense.');
                    }
                }
            });
        });
    });
</script>
@endsection