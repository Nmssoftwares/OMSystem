@extends('pc.layouts.app')

@section('content')
<style>
    .pc-slim-bar {
        margin-bottom: 12px;
        padding: 10px 14px;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .pc-nav-search {
        position: relative;
        width: 215px;
        max-width: 100%;
    }
    .pc-nav-search i {
        position: absolute;
        top: 50%;
        left: 10px;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }
    .pc-nav-search input {
        height: 32px;
        padding: 4px 10px 4px 30px;
        border: 1px solid #cbd5e1;
        border-radius: 9px;
        background: #f8fafc;
        font-size: 0.8rem;
    }
    .pc-nav-search input:focus {
        border-color: #1d3557;
        background: #ffffff;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }
    .pc-export-group .btn {
        display: inline-flex;
        height: 32px;
        align-items: center;
        gap: 4px;
        padding: 0 10px;
        border-color: #cbd5e1;
        border-radius: 0;
        background: #ffffff;
        color: #334155;
        font-size: 0.76rem;
        font-weight: 600;
    }
    .pc-export-group .btn:first-child {
        border-radius: 8px 0 0 8px;
    }
    .pc-export-group .btn:last-child {
        border-radius: 0 8px 8px 0;
    }
    .pc-export-group .btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }
    #transactionTypesTable_wrapper .dt-buttons,
    #transactionTypesTable_wrapper .dataTables_filter {
        display: none !important;
    }
    .pc-list-card {
        overflow: hidden !important;
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }
    .pc-list-card .dataTables_wrapper {
        padding: 0 0 12px;
    }
    .pc-list-card .dataTables_wrapper .dt-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        float: left;
        padding: 9px 12px;
    }
    .pc-list-card .dataTables_wrapper .dataTables_filter {
        float: right;
        padding: 9px 12px;
        font-size: 0.78rem;
    }
    .pc-list-card .dataTables_filter input {
        width: 190px;
        height: 34px;
        margin-left: 6px;
        padding: 4px 9px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        font-size: 0.8rem;
    }
    .pc-list-card .dt-button {
        margin: 0 !important;
        padding: 6px 11px !important;
        border: 1px solid #d5deea !important;
        border-radius: 8px !important;
        background: #ffffff !important;
        color: #1d3557 !important;
        font-size: 0.76rem !important;
        font-weight: 700 !important;
    }
    .pc-list-card table.dataTable thead th {
        padding: 9px 10px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 0.69rem;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .pc-list-card table.dataTable tbody td {
        padding: 8px 10px;
        border-bottom-color: #f1f5f9;
        font-size: 0.8rem;
        vertical-align: middle;
    }
    .pc-list-card .dataTables_empty {
        padding: 20px !important;
        color: #64748b;
        text-align: center;
    }
    .pc-modal.modal-content {
        overflow: hidden;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px !important;
    }
    .pc-modal .modal-header,
    .pc-modal .modal-footer {
        padding: 8px 16px;
        border-color: #e2e8f0;
    }
    .pc-modal .modal-body {
        padding: 8px 16px !important;
    }
    .pc-modal .form-control,
    .pc-modal .form-select {
        height: 34px;
        min-height: 34px;
        padding: 5px 9px;
        border-radius: 8px;
        font-size: 0.84rem;
    }
    .pc-modal .form-check {
        margin-top: 8px !important;
        margin-bottom: 2px;
    }
    .pc-modal .form-check-input {
        width: 36px !important;
        height: 18px !important;
    }
    .pc-modal .btn {
        border-radius: 8px;
    }
    [data-theme="dark"] .pc-list-card,
    [data-theme="dark"] .pc-slim-bar,
    [data-theme="dark"] .pc-modal.modal-content {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .pc-slim-bar .text-dark {
        color: #f1f5f9 !important;
    }
    [data-theme="dark"] .pc-nav-search input,
    [data-theme="dark"] .pc-export-group .btn {
        border-color: rgba(255, 255, 255, 0.16);
        background: rgba(255, 255, 255, 0.06);
        color: #f1f5f9;
    }
    [data-theme="dark"] .pc-nav-search input::placeholder {
        color: #94a3b8;
    }
    [data-theme="dark"] .pc-nav-search input:focus {
        border-color: #6b8eb5;
        background: #1e293b;
        box-shadow: 0 0 0 3px rgba(107, 142, 181, 0.2);
    }
    [data-theme="dark"] .pc-export-group .btn:hover {
        background: #334155;
        color: #ffffff;
    }
    [data-theme="dark"] .pc-list-card .dt-button {
        border-color: #475569 !important;
        background: #1e293b !important;
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .pc-list-card .dataTables_filter input,
    [data-theme="dark"] .pc-modal .form-control,
    [data-theme="dark"] .pc-modal .form-select {
        border-color: #475569;
        background: #1e293b;
        color: #f1f5f9;
    }
    [data-theme="dark"] .pc-list-card .dataTables_filter,
    [data-theme="dark"] .pc-list-card .dataTables_info,
    [data-theme="dark"] .pc-list-card .dataTables_paginate {
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .pc-list-card table.dataTable thead th {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(255, 255, 255, 0.12);
        color: #cbd5e1;
    }
    [data-theme="dark"] .pc-list-card table.dataTable tbody td {
        border-color: rgba(255, 255, 255, 0.08);
        color: #e2e8f0;
    }
    [data-theme="dark"] .pc-list-card table.dataTable tbody tr:hover > * {
        background: rgba(255, 255, 255, 0.05);
        color: #f8fafc;
    }
    [data-theme="dark"] .pc-list-card .dataTables_empty,
    [data-theme="dark"] .pc-modal .modal-title,
    [data-theme="dark"] .pc-modal .text-dark,
    [data-theme="dark"] .pc-modal .form-check-label {
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .pc-modal .text-muted {
        color: #a6b4c6 !important;
    }
    [data-theme="dark"] .pc-modal .modal-header,
    [data-theme="dark"] .pc-modal .modal-footer {
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] .pc-list-card .page-link {
        border-color: #475569;
        background: #1e293b;
        color: #e2e8f0;
    }
    [data-theme="dark"] .pc-list-card .page-item.active .page-link {
        border-color: #1d3557;
        background: #1d3557;
        color: #ffffff;
    }
    [data-theme="dark"] .pc-modal .input-floating-wrap .form-label-joint {
        background: var(--bs-body-bg);
        color: #cbd5e1;
    }
    @media (max-width: 575.98px) {
        .pc-list-card .dataTables_wrapper .dt-buttons,
        .pc-list-card .dataTables_wrapper .dataTables_filter {
            float: none;
        }
        .pc-list-card .dataTables_filter input {
            width: min(190px, 55vw);
        }
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h1 class="view-page-title mb-0">
                        <i class="bi bi-tags text-primary me-1"></i>Transaction Types
                    </h1>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTransactionTypeSearch" placeholder="Search types..." aria-label="Search transaction types">
                            </div>
                            <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export transaction types">
                                <button type="button" class="btn" id="customTransactionTypeExcelBtn" title="Download Excel">
                                    <i class="bi bi-file-earmark-excel text-success"></i>
                                    <span class="d-none d-sm-inline">Excel</span>
                                </button>
                                <button type="button" class="btn" id="customTransactionTypePdfBtn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    <span class="d-none d-sm-inline">PDF</span>
                                </button>
                            </div>
                        </div>
                        <a href="javascript:void(0)" id="openAddModalBtn" title="Add Transaction Type" class="btn view-page-action"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Transaction Type</a>
                    </div>
                </div>
            </header>
            <div class="card-soft pc-list-card">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="transactionTypesTable">
                        <thead>
                            <tr>
                                <th width="37%">Type Name</th>
                                <th width="20%" class="text-center">Deduct From Salary</th>
                                <th width="15%" class="text-center">Status</th>
                                <th width="20%" class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Transaction Type Modal -->
<div class="modal fade" id="addTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pc-modal">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">Add Transaction Type</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addTypeForm" novalidate>
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="input-floating-wrap">
                            <input type="text" class="form-control" id="add_type_name" name="type_name" placeholder=" " required>
                            <label class="form-label-joint">Type Name*</label>
                        </div>
                        <small class="text-danger error mt-1 d-block" id="add_type_name_error"></small>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" id="add_is_deduct" name="is_deduct_from_salary" value="1" style="cursor:pointer; width:40px; height:20px;">
                        <label class="form-check-label ms-2 fw-semibold text-dark" for="add_is_deduct" style="cursor:pointer;">
                            Deduct from worker salary?
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm px-4" id="saveTypeBtn" style="background-color: #1d3557; color: #fff; font-weight: 600;">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Transaction Type Modal -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content pc-modal">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold">Edit Transaction Type</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editTypeForm" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_type_id" name="id">
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="input-floating-wrap">
                            <input type="text" class="form-control" id="edit_type_name" name="type_name" placeholder=" " required>
                            <label class="form-label-joint">Type Name*</label>
                        </div>
                        <small class="text-danger error mt-1 d-block" id="edit_type_name_error"></small>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" id="edit_is_deduct" name="is_deduct_from_salary" value="1" style="cursor:pointer; width:40px; height:20px;">
                        <label class="form-check-label ms-2 fw-semibold text-dark" for="edit_is_deduct" style="cursor:pointer;">
                            Deduct from worker salary?
                        </label>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm px-4" id="updateTypeBtn" style="background-color: #1d3557; color: #fff; font-weight: 600;">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg pc-modal">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Are you sure?</h5>
                <p class="text-muted small mb-3">This transaction type will be deleted permanently.</p>
                <input type="hidden" id="delete_type_id">
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3" id="confirmDeleteTypeBtn">Yes, Delete</button>
                </div>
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

        const addModal = new bootstrap.Modal(document.getElementById('addTypeModal'));
        const editModal = new bootstrap.Modal(document.getElementById('editTypeModal'));
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteTypeModal'));

        // Open Add Modal via Floating Button
        $('#openAddModalBtn').on('click', function() {
            $('#addTypeForm')[0].reset();
            $('#add_type_name').removeClass('is-invalid');
            $('#add_type_name_error').html('');
            addModal.show();
        });

        // Add Form Submit
        $('#addTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            $('#add_type_name').removeClass('is-invalid');
            $('#add_type_name_error').html('');

            if (!$('#add_type_name').val().trim()) {
                $('#add_type_name').addClass('is-invalid');
                $('#add_type_name_error').text('Type name is required.');
                return;
            }

            const btn = $('#saveTypeBtn');
            btn.prop('disabled', true).text('Saving...');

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
                    if (res.status === 'success') {
                        addModal.hide();
                        table.ajax.reload(null, false);
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save');
                    formValidation.requestError(form, xhr, 'Error saving type.');
                }
            });
        });

        // Open Edit Modal
        $(document).on('click', '.editTypeBtn', function() {
            let id = $(this).data('id');
            let name = $(this).data('name');
            let deduct = parseInt($(this).data('deduct')) === 1;

            $('#edit_type_id').val(id);
            $('#edit_type_name').val(name).removeClass('is-invalid');
            $('#edit_type_name_error').html('');
            $('#edit_is_deduct').prop('checked', deduct);

            editModal.show();
        });

        // Edit Form Submit
        $('#editTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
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

            let updateUrl = "{{ route('pc.transaction_types.update', ':id') }}".replace(':id', id);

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
                    if (res.status === 'success') {
                        editModal.hide();
                        table.ajax.reload(null, false);
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update');
                    formValidation.requestError(form, xhr, 'Error updating type.');
                }
            });
        });

        // Toggle Salary Deduction Switch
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
                    formValidation.formError(document.getElementById('transactionTypesTable').closest('.card-soft'), 'Failed to update deduction setting.');
                }
            });
        });

        // Toggle Status Switch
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
                    formValidation.formError(document.getElementById('transactionTypesTable').closest('.card-soft'), 'Failed to update status.');
                }
            });
        });

        // 1. Open Delete Modal on Delete Button Click
        $(document).on('click', '.deleteTypeBtn', function() {
            let id = $(this).data('id');
            $('#delete_type_id').val(id);
            deleteModal.show();
        });

        // 2. Confirm Delete AJAX Request
        $('#confirmDeleteTypeBtn').on('click', function() {
            let id = $('#delete_type_id').val();
            let btn = $(this);
            let deleteUrl = "{{ route('pc.transaction_types.destroy', ':id') }}".replace(':id', id);

            btn.prop('disabled', true).text('Deleting...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: deleteUrl,
                type: "POST",
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    _method: 'DELETE'
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    deleteModal.hide();

                    if (res.status === 'success') {
                        table.ajax.reload(null, false);
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                    } else {
                        formValidation.formError(document.getElementById('transactionTypesTable').closest('.card-soft'), res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    formValidation.requestError(document.getElementById('deleteTypeModal'), xhr, 'Failed to delete transaction type.');
                }
            });
        });
    });
</script>
@endsection