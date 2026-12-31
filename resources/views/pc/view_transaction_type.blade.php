@extends('shared.layouts.app')

@section('content')
<style>
    #transactionTypesTable_wrapper .dt-buttons,
    #transactionTypesTable_wrapper .dataTables_filter {
        display: none !important;
    }

    .pc-type-switch-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.75rem 1rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 10px;
        background: var(--bs-tertiary-bg);
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pc-type-switch-card:hover {
        border-color: #334e68;
        background: var(--bs-body-bg);
    }

    .pc-type-switch-card .form-check-input {
        width: 2.5rem;
        height: 1.25rem;
        margin: 0;
        cursor: pointer;
    }

    .pc-type-switch-card .form-check-input:checked {
        background-color: #334e68;
        border-color: #334e68;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0">
                    <i class="bi bi-tags text-primary me-1" aria-hidden="true"></i>Transaction Types
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTransactionTypeSearch" placeholder="Search types..." aria-label="Search transaction types">
                        </div>
                        <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export transaction types">
                            <button type="button" class="btn" id="customTransactionTypeExcelBtn" title="Download Excel">
                                <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>
                                <span class="d-none d-sm-inline">Excel</span>
                            </button>
                            <button type="button" class="btn" id="customTransactionTypePdfBtn" title="Download PDF">
                                <i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>
                                <span class="d-none d-sm-inline">PDF</span>
                            </button>
                        </div>
                    </div>
                    <button type="button" id="openAddModalBtn" title="Add Transaction Type" class="btn view-page-action">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Transaction Type
                    </button>
                </div>
            </header>

            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="transactionTypesTable">
                        <thead>
                            <tr>
                                <th>Type Name</th>
                                <th class="text-center">Deduct From Salary</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Transaction Type Modal -->
<div class="modal fade" id="addTypeModal" tabindex="-1" aria-labelledby="addTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addTypeModalTitle">Add Transaction Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addTypeForm" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="add_type_name">Type Name*</label>
                        <input type="text" class="form-control" id="add_type_name" name="type_name" placeholder="e.g. Advance, Travel, Meals" required>
                        <small class="text-danger error mt-1 d-block" id="add_type_name_error"></small>
                    </div>

                    <label class="pc-type-switch-card" for="add_is_deduct">
                        <span>
                            <span class="d-block fw-semibold small text-dark">Deduct from worker salary</span>
                            <small class="text-muted d-block">Include this type in payroll salary deductions.</small>
                        </span>
                        <span class="form-check form-switch m-0 p-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="add_is_deduct" name="is_deduct_from_salary" value="1">
                        </span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="saveTypeBtn" style="background-color: #334e68; color: #fff; border: none;">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Transaction Type Modal -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-labelledby="editTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editTypeModalTitle">Edit Transaction Type</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTypeForm" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_type_id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small" for="edit_type_name">Type Name*</label>
                        <input type="text" class="form-control" id="edit_type_name" name="type_name" placeholder="e.g. Advance, Travel, Meals" required>
                        <small class="text-danger error mt-1 d-block" id="edit_type_name_error"></small>
                    </div>

                    <label class="pc-type-switch-card" for="edit_is_deduct">
                        <span>
                            <span class="d-block fw-semibold small text-dark">Deduct from worker salary</span>
                            <small class="text-muted d-block">Include this type in payroll salary deductions.</small>
                        </span>
                        <span class="form-check form-switch m-0 p-0">
                            <input class="form-check-input" type="checkbox" role="switch" id="edit_is_deduct" name="is_deduct_from_salary" value="1">
                        </span>
                    </label>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="updateTypeBtn" style="background-color: #334e68; color: #fff; border: none;">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTypeModal" tabindex="-1" aria-labelledby="deleteTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTypeModalTitle"><i class="bi bi-exclamation-circle text-danger me-2" aria-hidden="true"></i>Are you sure?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0">This transaction type will be deleted permanently.</p>
                <input type="hidden" id="delete_type_id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteTypeBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const table = $('#transactionTypesTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('pc.transaction_types.datatable') }}",
            dom: 'Bfrtip',
            buttons: [{
                    extend: 'excel',
                    text: 'Excel',
                    className: 'buttons-excel dt-button',
                    exportOptions: {
                        columns: [0, 1, 2],
                        format: {
                            body: function(data, row, column, node) {
                                if (column === 1 || column === 2) {
                                    let isChecked = $(node).find('input[type="checkbox"]').is(':checked');
                                    return isChecked ? 'Yes' : 'No';
                                }
                                return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                            }
                        }
                    }
                },
                {
                    text: 'PDF',
                    className: 'buttons-pdf dt-button',
                    action: function(e, dt, node, config) {
                        window.location.href = "{{ route('pc.transaction_types.export.pdf') }}";
                    }
                }
            ],
            columns: [{
                    data: 'type_name_col',
                    name: 'type_name'
                },
                {
                    data: 'deduct_badge',
                    name: 'is_deduct_from_salary',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                },
            ]
        });

        let searchTimer;
        $('#customTransactionTypeSearch').on('keyup input', function() {
            const searchTerm = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                table.search(searchTerm).draw();
            }, 250);
        });

        $('#customTransactionTypeExcelBtn').on('click', function() {
            table.button('.buttons-excel').trigger();
        });

        $('#customTransactionTypePdfBtn').on('click', function() {
            window.location.href = "{{ route('pc.transaction_types.export.pdf') }}";
        });

        $('#openAddModalBtn').on('click', function() {
            $('#addTypeForm')[0].reset();
            $('#add_type_name').removeClass('is-invalid');
            $('#add_type_name_error').html('');
            $('#addTypeModal').modal('show');
        });

        $('#addTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;
            $('#add_type_name').removeClass('is-invalid');
            $('#add_type_name_error').html('');

            if (!$('#add_type_name').val().trim()) {
                $('#add_type_name').addClass('is-invalid');
                $('#add_type_name_error').text('Type name is required.');
                return;
            }

            const btn = $('#saveTypeBtn');
            btn.prop('disabled', true).text('Saving...');
            $('#nms-loader-overlay').addClass('active');

            let formData = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                type_name: $('#add_type_name').val().trim(),
                is_deduct_from_salary: $('#add_is_deduct').is(':checked') ? 1 : 0
            };

            $.ajax({
                url: "{{ route('pc.transaction_types.store') }}",
                type: "POST",
                data: formData,
                success: function(res) {
                    btn.prop('disabled', false).text('Save');
                    $('#nms-loader-overlay').removeClass('active');
                    if (res.status === 'success') {
                        $('#addTypeModal').modal('hide');
                        table.ajax.reload(null, false);
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error saving type.');
                    }
                }
            });
        });

        $(document).on('click', '.editTypeBtn', function() {
            let id = $(this).data('id');
            let name = $(this).data('name');
            let deduct = parseInt($(this).data('deduct')) === 1;

            $('#edit_type_id').val(id);
            $('#edit_type_name').val(name).removeClass('is-invalid');
            $('#edit_type_name_error').html('');
            $('#edit_is_deduct').prop('checked', deduct);

            $('#editTypeModal').modal('show');
        });

        $('#editTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;
            $('#edit_type_name').removeClass('is-invalid');
            $('#edit_type_name_error').html('');

            let id = $('#edit_type_id').val();
            let name = $('#edit_type_name').val().trim();

            if (!name) {
                $('#edit_type_name').addClass('is-invalid');
                $('#edit_type_name_error').text('Type name is required.');
                return;
            }

            const btn = $('#updateTypeBtn');
            btn.prop('disabled', true).text('Updating...');
            $('#nms-loader-overlay').addClass('active');

            let updateUrl = "{{ route('pc.transaction_types.update', ':id') }}".replace(':id', encodeURIComponent(id));

            $.ajax({
                url: updateUrl,
                type: "POST",
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    _method: 'PUT',
                    type_name: name,
                    is_deduct_from_salary: $('#edit_is_deduct').is(':checked') ? 1 : 0
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Update');
                    $('#nms-loader-overlay').removeClass('active');
                    if (res.status === 'success') {
                        $('#editTypeModal').modal('hide');
                        table.ajax.reload(null, false);
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error updating type.');
                    }
                }
            });
        });

        $(document).on('change', '.deduction-toggle', function() {
            let id = $(this).data('id');
            let val = $(this).is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('pc.transaction_types.toggle_deduction') }}",
                type: "POST",
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    id: id,
                    is_deduct_from_salary: val
                },
                success: function(res) {
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                },
                error: function() {
                    table.ajax.reload(null, false);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.formError(document.getElementById('transactionTypesTable').closest('.card-soft'), 'Failed to update deduction setting.');
                    }
                }
            });
        });

        $(document).on('change', '.status-toggle', function() {
            let id = $(this).data('id');
            let status = $(this).is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('pc.transaction_types.update_status') }}",
                type: "POST",
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    id: id,
                    status: status
                },
                success: function(res) {
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                },
                error: function() {
                    table.ajax.reload(null, false);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.formError(document.getElementById('transactionTypesTable').closest('.card-soft'), 'Failed to update status.');
                    }
                }
            });
        });

        $(document).on('click', '.deleteTypeBtn', function() {
            $('#delete_type_id').val($(this).data('id'));
            $('#deleteTypeModal').modal('show');
        });

        $('#confirmDeleteTypeBtn').on('click', function() {
            let id = $('#delete_type_id').val();
            let btn = $(this);
            let deleteUrl = "{{ route('pc.transaction_types.destroy', ':id') }}".replace(':id', encodeURIComponent(id));

            btn.prop('disabled', true).text('Deleting...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: deleteUrl,
                type: "POST",
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    _method: 'DELETE'
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    $('#deleteTypeModal').modal('hide');

                    if (res.status === 'success') {
                        table.ajax.reload(null, false);
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                    } else if (typeof formValidation !== 'undefined') {
                        formValidation.formError(document.getElementById('transactionTypesTable').closest('.card-soft'), res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('deleteTypeModal'), xhr, 'Failed to delete transaction type.');
                    }
                }
            });
        });
    });
</script>
@endsection