@extends('shared.layouts.app')

@section('content')
<style>
    .ps-field-label {
        font-size: 0.73rem;
        font-weight: 700;
        color: #475569;
        margin-bottom: 3px;
        display: block;
    }

    [data-theme="dark"] .ps-field-label {
        color: #cbd5e1;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Row 1: Unified Top Navbar -->
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h1 class="view-page-title mb-0">
                            <i class="bi bi-tags text-primary me-1" aria-hidden="true"></i>Project Types
                        </h1>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTableSearch" placeholder="Search project type..." aria-label="Search project types">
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
                        </div>

                        <button type="button" class="btn view-page-action" id="openAddTypeModalBtn" data-bs-toggle="modal" data-bs-target="#addTypeModal">
                            <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Type
                        </button>
                    </div>
                </div>
            </header>

            <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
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
<div class="modal fade" id="addTypeModal" tabindex="-1" aria-labelledby="addTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="addTypeForm" novalidate>
                @csrf
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-tags-fill fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="addTypeModalTitle">Add Project Type</h5>
                            <small class="text-muted">Create a new category for classifying projects.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="type_name" id="add_type_name" placeholder=" " required>
                        <label for="add_type_name" class="form-label-joint">Project Type Name*</label>
                    </div>
                    <small class="form-text text-muted d-block mt-1">Example: Residential, Commercial, Infrastructure</small>
                    <small class="text-danger error mt-1 d-block" id="add_type_name_error"></small>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="saveTypeBtn" style="background-color: #334e68; color: #fff; border: none;">Save Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. EDIT MODAL -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-labelledby="editTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="editTypeForm" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_type_id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-tags-fill fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="editTypeModalTitle">Edit Project Type</h5>
                            <small class="text-muted">Update the selected project type name.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="type_name" id="edit_type_name" placeholder=" " required>
                        <label for="edit_type_name" class="form-label-joint">Project Type Name*</label>
                    </div>
                    <small class="text-danger error mt-1 d-block" id="edit_type_name_error"></small>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="updateTypeBtn" style="background-color: #334e68; color: #fff; border: none;">Update Type</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. DELETE MODAL -->
<div class="modal fade" id="deleteTypeModal" tabindex="-1" aria-labelledby="deleteTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteTypeModalTitle">Delete Type?</h5>
                        <small class="text-muted">This action cannot be undone.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">This project type will be deleted permanently.</p>
                <input type="hidden" id="delete_type_id">
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteTypeBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let typesTable;

    $(document).ready(function() {
        typesTable = $('#projectTypesTable').DataTable({
            processing: true,
            serverSide: true,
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
                        body: function(data, row, column) {
                            if (column === 1) {
                                return /checked/i.test(data || '') ? 'Active' : 'Inactive';
                            }
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'type_name_col',
                    name: 'type_name'
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    className: 'text-center',
                    orderable: false,
                    searchable: false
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

        if (window.OmsTableUI) {
            OmsTableUI.bindSearch(typesTable);
            OmsTableUI.bindExcel(typesTable);
            OmsTableUI.bindPdf("{{ route('ps.project-types.export.pdf') }}");
        } else {
            let searchTimer;
            $('#customTableSearch').on('keyup input', function() {
                const val = $(this).val();
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    typesTable.search(val).draw();
                }, 250);
            });

            $('#customExcelBtn').on('click', function() {
                typesTable.button('.buttons-excel').trigger();
            });

            $('#customPdfBtn').on('click', function() {
                window.location.href = "{{ route('ps.project-types.export.pdf') }}";
            });
        }

        $('#openAddTypeModalBtn').on('click', function() {
            const form = document.getElementById('addTypeForm');
            form.reset();
            $('#add_type_name_error').text('');
            $('#add_type_name').removeClass('is-invalid');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }
        });

        // 1. Add Type Form Submit
        $('#addTypeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let btn = $('#saveTypeBtn');
            btn.prop('disabled', true).text('Saving...');
            $('#add_type_name_error').text('');
            $('#add_type_name').removeClass('is-invalid');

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
            const form = document.getElementById('editTypeForm');
            let id = $(this).data('id');
            let name = $(this).data('name');
            $('#edit_type_id').val(id);
            $('#edit_type_name').val(name).removeClass('is-invalid');
            $('#edit_type_name_error').text('');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }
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
            $('#edit_type_name').removeClass('is-invalid');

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