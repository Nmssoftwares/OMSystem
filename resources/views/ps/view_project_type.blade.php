@extends('ps.layouts.app')

@section('content')
<style>
    .ps-slim-bar {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 10px 14px;
    }
    .ps-table-card {
        background: #ffffff;
        border: 1px solid rgba(15, 23, 42, 0.08);
        border-radius: 14px;
        padding: 0 0 12px 0;
        overflow: hidden;
    }

    /* Inline Navbar Search */
    .ps-nav-search {
        position: relative;
        width: 210px;
        max-width: 100%;
    }
    .ps-nav-search i {
        position: absolute;
        left: 10px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 0.8rem;
        pointer-events: none;
    }
    .ps-nav-search input {
        padding-left: 30px;
        padding-right: 10px;
        height: 32px;
        font-size: 0.8rem;
        border-radius: 9px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        transition: all 0.15s ease;
    }
    .ps-nav-search input:focus {
        background: #ffffff;
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }

    /* Compact Export Pill Group */
    .ps-export-group .btn {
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
    .ps-export-group .btn:hover {
        background: #f1f5f9;
        color: #0f172a;
    }

    /* Hide default DataTables top controls */
    #projectTypesTable_wrapper .dt-buttons,
    #projectTypesTable_wrapper .dataTables_filter {
        display: none !important;
    }

    /* Edge-to-Edge Table Polish */
    #projectTypesTable {
        margin-top: 0 !important;
    }
    #projectTypesTable thead th {
        background-color: #f8fafc;
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #64748b;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    #projectTypesTable tbody td {
        padding: 11px 14px;
        font-size: 0.85rem;
        border-bottom: 1px solid #f1f5f9;
    }
    #projectTypesTable tbody tr:hover {
        background-color: #f8fafc;
    }
    #projectTypesTable tbody tr:last-child td {
        border-bottom: none;
    }
    #projectTypesTable_wrapper .dataTables_info {
        font-size: 0.78rem;
        color: #64748b;
        padding: 12px 16px 0 16px;
    }
    #projectTypesTable_wrapper .dataTables_paginate {
        padding: 8px 16px 0 16px;
    }
    #projectTypesTable_wrapper .page-link {
        border-radius: 8px !important;
        margin: 0 2px;
        font-size: 0.78rem;
        font-weight: 600;
    }

    /* Compact Modal Form Inputs */
    .ps-field-label {
        font-size: 0.73rem;
        font-weight: 700;
        color: #475569;
        margin-bottom: 3px;
        display: block;
    }
    .ps-input-sm {
        height: 34px;
        font-size: 0.82rem;
        border-radius: 8px;
        border-color: #cbd5e1;
    }
    .ps-input-sm:focus {
        border-color: #1d3557;
        box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
    }

    /* Dark Mode Support */
    [data-theme="dark"] .ps-slim-bar,
    [data-theme="dark"] .ps-table-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
    [data-theme="dark"] .ps-nav-search input,
    [data-theme="dark"] .ps-export-group .btn {
        background: rgba(255, 255, 255, 0.06);
        border-color: rgba(255, 255, 255, 0.16);
        color: #f1f5f9;
    }
    [data-theme="dark"] .ps-slim-bar .text-dark,
    [data-theme="dark"] .ps-table-card .text-dark {
        color: #f1f5f9 !important;
    }
    [data-theme="dark"] .ps-nav-search input::placeholder {
        color: #94a3b8;
    }
    [data-theme="dark"] .ps-nav-search input:focus,
    [data-theme="dark"] .ps-input-sm:focus {
        background: #1e293b;
        border-color: #6b8eb5;
        box-shadow: 0 0 0 3px rgba(107, 142, 181, 0.2);
    }
    [data-theme="dark"] .ps-export-group .btn:hover {
        background: #334155;
        color: #ffffff;
    }
    [data-theme="dark"] #projectTypesTable thead th {
        background-color: rgba(255, 255, 255, 0.04);
        color: #cbd5e1;
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] #projectTypesTable tbody td,
    [data-theme="dark"] #projectTypesTable tbody tr {
        color: #e2e8f0;
        border-color: rgba(255, 255, 255, 0.08);
    }
    [data-theme="dark"] #projectTypesTable tbody tr:hover > * {
        background-color: rgba(255, 255, 255, 0.05);
        color: #f8fafc;
    }
    [data-theme="dark"] #projectTypesTable_wrapper .dataTables_info,
    [data-theme="dark"] #projectTypesTable_wrapper .dataTables_empty {
        color: #cbd5e1;
    }
    [data-theme="dark"] #projectTypesTable_wrapper .page-link {
        background-color: #1e293b;
        border-color: #475569;
        color: #e2e8f0;
    }
    [data-theme="dark"] #projectTypesTable_wrapper .page-item.active .page-link {
        background-color: #1d3557;
        border-color: #1d3557;
        color: #ffffff;
    }
    [data-theme="dark"] .ps-field-label {
        color: #cbd5e1;
    }
    [data-theme="dark"] .ps-input-sm {
        background-color: #1e293b;
        border-color: #475569;
        color: #f1f5f9;
    }
    [data-theme="dark"] .ps-input-sm::placeholder {
        color: #94a3b8;
    }
    [data-theme="dark"] .modal-content {
        background: var(--bs-body-bg);
        color: #e2e8f0;
    }
    [data-theme="dark"] .modal-header,
    [data-theme="dark"] .modal-footer {
        background: #1e293b !important;
        border-color: rgba(255, 255, 255, 0.12);
    }
    [data-theme="dark"] .modal-title {
        color: #f1f5f9 !important;
    }
    [data-theme="dark"] .modal-body .text-dark {
        color: #f1f5f9 !important;
    }
    [data-theme="dark"] .modal-body .text-muted {
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .modal .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%);
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar -->
            <div class="ps-slim-bar shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 1.02rem;">
                            <i class="bi bi-tags-fill text-primary me-1"></i>Project Types
                        </h5>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="ps-nav-search">
                            <i class="bi bi-search"></i>
                            <input type="text" class="form-control form-control-sm" id="customTableSearch" placeholder="Search project type...">
                        </div>

                        <div class="btn-group btn-group-sm ps-export-group" role="group" aria-label="Export">
                            <button type="button" class="btn" id="customExcelBtn" title="Download Excel" style="border-radius: 8px 0 0 8px;">
                                <i class="bi bi-file-earmark-excel text-success"></i>
                                <span class="d-none d-sm-inline">Excel</span>
                            </button>
                            <button type="button" class="btn" id="customPdfBtn" title="Download PDF" style="border-radius: 0 8px 8px 0;">
                                <i class="bi bi-file-earmark-pdf text-danger"></i>
                                <span class="d-none d-sm-inline">PDF</span>
                            </button>
                        </div>

                        <button type="button" class="btn btn-sm px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#addTypeModal" style="height: 32px; display: inline-flex; align-items: center; background-color: #1d3557; color: #fff; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-plus-circle-fill me-1"></i>Add Type
                        </button>
                    </div>
                </div>
            </div>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft ps-table-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100 mb-0" id="projectTypesTable">
                        <thead>
                            <tr>
                                <th>Project Type Name</th>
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

<!-- 1. ADD MODAL -->
<div class="modal fade" id="addTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <form id="addTypeForm" novalidate>
                @csrf
                <div class="modal-header bg-light py-2 px-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-plus-circle-fill me-1 text-primary"></i>Add Project Type
                    </h6>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <label for="add_type_name" class="ps-field-label">Project Type Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm ps-input-sm" name="type_name" id="add_type_name" placeholder="e.g. Residential, Commercial" required>
                    <small class="text-danger error mt-1 d-block" id="add_type_name_error" style="font-size: 0.72rem;"></small>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-sm px-3 fw-bold" id="saveTypeBtn" style="background-color: #1d3557; color: #fff; border-radius: 8px;">Save Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. EDIT MODAL -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <form id="editTypeForm" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_type_id">
                <div class="modal-header bg-light py-2 px-3">
                    <h6 class="modal-title fw-bold text-dark mb-0">
                        <i class="bi bi-pencil-square me-1 text-primary"></i>Edit Project Type
                    </h6>
                    <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <label for="edit_type_name" class="ps-field-label">Project Type Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm ps-input-sm" name="type_name" id="edit_type_name" placeholder="Enter project type name" required>
                    <small class="text-danger error mt-1 d-block" id="edit_type_name_error" style="font-size: 0.72rem;"></small>
                </div>
                <div class="modal-footer bg-light py-2 px-3">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                    <button type="submit" class="btn btn-sm px-3 fw-bold" id="updateTypeBtn" style="background-color: #1d3557; color: #fff; border-radius: 8px;">Update Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. DELETE MODAL -->
<div class="modal fade" id="deleteTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header py-2 px-3">
                <h6 class="modal-title fw-bold text-dark mb-0">
                    <i class="bi bi-exclamation-circle-fill text-danger me-1"></i>Delete Type?
                </h6>
                <button type="button" class="btn-close btn-sm" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-2 px-3">
                <p class="text-muted small mb-0">This project type will be deleted permanently.</p>
                <input type="hidden" id="delete_type_id">
            </div>
            <div class="modal-footer py-2 px-3">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 fw-semibold" data-bs-dismiss="modal" style="border-radius: 8px;">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm px-3 fw-semibold" id="confirmDeleteTypeBtn" style="border-radius: 8px;">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let typesTable;

    $(document).ready(function() {
        // Initialize DataTable
        typesTable = $('#projectTypesTable').DataTable({
            processing: true,
            serverSide: true,
            language: {
                emptyTable: `
                    <div class="py-4 text-center">
                        <i class="bi bi-tags text-muted d-block mb-2" style="font-size: 28px;"></i>
                        <div class="fw-bold text-dark mb-1">No project types added yet</div>
                        <button type="button" class="btn btn-sm px-3 mt-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#addTypeModal" style="background-color: #1d3557; color: #fff; border-radius: 8px;">
                            <i class="bi bi-plus-lg me-1"></i>Add Type
                        </button>
                    </div>`,
                zeroRecords: `
                    <div class="py-3 text-center text-muted">
                        No matching project types found.
                    </div>`
            },
            ajax: {
                url: "{{ route('ps.project-types.datatable') }}",
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1],
                    format: {
                        body: function(data) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [
                { data: 'type_name_col', name: 'type_name' },
                { data: 'status_badge', name: 'status', className: 'text-center', orderable: false, searchable: false },
                { data: 'action', name: 'action', className: 'text-center', orderable: false, searchable: false }
            ]
        });

        // Custom Navbar Search -> DataTable Search
        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                typesTable.search(val).draw();
            }, 250);
        });

        // Custom Navbar Excel & PDF Triggers
        $('#customExcelBtn').on('click', function() {
            typesTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('ps.project-types.export.pdf') }}";
        });

        // 1. Add Type Form Submit
        $('#addTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let btn = $('#saveTypeBtn');
            btn.prop('disabled', true).text('Saving...');
            $('#add_type_name_error').text('');

            $.ajax({
                url: "{{ route('ps.project-types.store') }}",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Type');
                    $('#addTypeModal').modal('hide');
                    $('#addTypeForm')[0].reset();
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    typesTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Type');
                    formValidation.requestError(form, xhr, 'Error adding project type.');
                }
            });
        });

        // 2. Open Edit Modal & Populate Data
        $(document).on('click', '.editTypeBtn', function() {
            let id = $(this).data('id');
            let name = $(this).data('name');
            $('#edit_type_id').val(id);
            $('#edit_type_name').val(name);
            $('#edit_type_name_error').text('');
            $('#editTypeModal').modal('show');
        });

        // Edit Type Form Submit
        $('#editTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let id = $('#edit_type_id').val();
            let btn = $('#updateTypeBtn');
            btn.prop('disabled', true).text('Updating...');
            $('#edit_type_name_error').text('');

            $.ajax({
                url: "{{ url('ps/project-types/update') }}/" + id,
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Update Type');
                    $('#editTypeModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    typesTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update Type');
                    formValidation.requestError(form, xhr, 'Error updating project type.');
                }
            });
        });

        // 3. Status Toggle AJAX
        $(document).on('change', '.status-toggle', function() {
            let toggle = $(this);
            let id = toggle.data('id');
            let status = toggle.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('ps.project-types.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    typesTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    toggle.prop('checked', !status);
                    formValidation.requestError(document.getElementById('projectTypesTable').closest('.card-soft'), xhr, 'Error updating status.');
                }
            });
        });

        // 4. Open Delete Modal
        $(document).on('click', '.deleteTypeBtn', function() {
            let id = $(this).data('id');
            $('#delete_type_id').val(id);
            $('#deleteTypeModal').modal('show');
        });

        // Confirm Delete AJAX
        $('#confirmDeleteTypeBtn').on('click', function() {
            let id = $('#delete_type_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('ps/project-types/delete') }}/" + id,
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#deleteTypeModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    typesTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    formValidation.requestError(document.getElementById('deleteTypeModal'), xhr, 'Error deleting project type.');
                }
            });
        });
    });
</script>
@endsection