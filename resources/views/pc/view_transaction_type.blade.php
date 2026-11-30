@extends('pc.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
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
        <div class="modal-content" style="border-radius: 12px;">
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
                    <button type="submit" class="btn btn-sm px-4" id="saveTypeBtn" style="background-color: #334e68; color: #fff; font-weight: 600;">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Transaction Type Modal -->
<div class="modal fade" id="editTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px;">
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
                    <button type="submit" class="btn btn-sm px-4" id="updateTypeBtn" style="background-color: #334e68; color: #fff; font-weight: 600;">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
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

<a href="javascript:void(0)" id="openAddModalBtn" title="Add Transaction Type" class="floating-action-btn">
    <i class="bi bi-plus-lg"></i>
</a>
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
                    let msg = xhr.responseJSON?.errors?.type_name?.[0] || xhr.responseJSON?.message || 'Error saving type.';
                    $('#add_type_name').addClass('is-invalid');
                    $('#add_type_name_error').text(msg);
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
                    let msg = xhr.responseJSON?.errors?.type_name?.[0] || xhr.responseJSON?.message || 'Error updating type.';
                    $('#edit_type_name').addClass('is-invalid');
                    $('#edit_type_name_error').text(msg);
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
                    if (typeof showAlert === 'function') showAlert('danger', 'Failed to update deduction setting.');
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
                    if (typeof showAlert === 'function') showAlert('danger', 'Failed to update status.');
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
                        if (typeof showAlert === 'function') showAlert('danger', res.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    deleteModal.hide();
                    let msg = xhr.responseJSON?.message || 'Failed to delete transaction type.';
                    if (typeof showAlert === 'function') {
                        showAlert('danger', msg);
                    } else {
                        alert(msg);
                    }
                }
            });
        });
    });
</script>
@endsection