@extends('shared.layouts.app')

@section('content')
<style>
    #masterBanksTable_wrapper .dt-buttons,
    #masterBanksTable_wrapper .dataTables_filter {
        display: none !important;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0">
                    <i class="bi bi-bank2 text-primary me-1" aria-hidden="true"></i>Bank List
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search bank, code or IFSC..." aria-label="Search bank list">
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
                    <button type="button" class="btn view-page-action" data-bs-toggle="modal" data-bs-target="#addMasterBankModal">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Bank
                    </button>
                </div>
            </header>

            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="masterBanksTable">
                        <thead>
                            <tr>
                                <th>Bank Name</th>
                                <th>Short Code</th>
                                <th>IFSC Prefix</th>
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

<!-- ADD CUSTOM BANK MODAL -->
<div class="modal fade" id="addMasterBankModal" tabindex="-1" aria-labelledby="addMasterBankModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="addMasterBankForm" novalidate>
                @csrf
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-bank fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="addMasterBankModalTitle">Add Custom Bank</h5>
                            <small class="text-muted">Added banks will be available for your company only.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="name" id="add_bank_name" maxlength="150" placeholder=" " required>
                                <label class="form-label-joint" for="add_bank_name">Bank Name*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_name_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control text-uppercase" name="short_code" id="add_short_code" maxlength="30" placeholder=" ">
                                <label class="form-label-joint" for="add_short_code">Short Code</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_short_code_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control text-uppercase ifsc-prefix-input" name="ifsc_prefix" id="add_ifsc_prefix" maxlength="5" placeholder=" ">
                                <label class="form-label-joint" for="add_ifsc_prefix">IFSC Prefix</label>
                            </div>
                            <small class="form-text text-muted d-block mt-1">5 characters: 4 letters + 5th character 0.</small>
                            <small class="text-danger error d-block" id="add_ifsc_prefix_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="saveMasterBankBtn" style="background-color: #334e68; color: #fff; border: none;">Save Bank</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT CUSTOM BANK MODAL -->
<div class="modal fade" id="editMasterBankModal" tabindex="-1" aria-labelledby="editMasterBankModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="editMasterBankForm" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_master_bank_id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-pencil-square fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="editMasterBankModalTitle">Edit Custom Bank</h5>
                            <small class="text-muted">Update your company's custom bank entry.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="name" id="edit_bank_name" maxlength="150" placeholder=" " required>
                                <label class="form-label-joint" for="edit_bank_name">Bank Name*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_name_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control text-uppercase" name="short_code" id="edit_short_code" maxlength="30" placeholder=" ">
                                <label class="form-label-joint" for="edit_short_code">Short Code</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_short_code_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control text-uppercase ifsc-prefix-input" name="ifsc_prefix" id="edit_ifsc_prefix" maxlength="5" placeholder=" ">
                                <label class="form-label-joint" for="edit_ifsc_prefix">IFSC Prefix</label>
                            </div>
                            <small class="form-text text-muted d-block mt-1">5 characters: 4 letters + 5th character 0.</small>
                            <small class="text-danger error d-block" id="edit_ifsc_prefix_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="updateMasterBankBtn" style="background-color: #334e68; color: #fff; border: none;">Update Bank</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DELETE CUSTOM BANK MODAL -->
<div class="modal fade" id="deleteMasterBankModal" tabindex="-1" aria-labelledby="deleteMasterBankModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteMasterBankModalTitle">Delete Bank?</h5>
                        <small class="text-muted">This custom bank will be removed permanently.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">Are you sure you want to delete this custom bank?</p>
                <input type="hidden" id="delete_master_bank_id">
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteMasterBankBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let masterBanksTable;
    const IFSC_PREFIX_PATTERN = /^[A-Z]{4}0$/;

    function validateIfscPrefixInput(selector, errorSelector, showError = true) {
        const $input = $(selector);
        const $error = $(errorSelector);
        const cleaned = String($input.val() || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase().substring(0, 5);
        $input.val(cleaned);

        if (!cleaned) {
            $input.removeClass('is-invalid');
            if (showError) $error.text('');
            return true;
        }

        if (!IFSC_PREFIX_PATTERN.test(cleaned)) {
            if (showError) {
                $input.addClass('is-invalid');
                $error.text('IFSC prefix must be 5 characters with 5th character as 0.');
            }
            return false;
        }

        $input.removeClass('is-invalid');
        $error.text('');
        return true;
    }

    $(document).ready(function() {
        masterBanksTable = $('#masterBanksTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('ba.banks.datatable') }}"
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3],
                    format: {
                        body: function(data, row, column) {
                            if (column === 3) {
                                const isChecked = /checked/i.test(data || '');
                                return isChecked ? 'Active' : 'Inactive';
                            }
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'bank_name_col',
                    name: 'name'
                },
                {
                    data: 'short_code_col',
                    name: 'short_code'
                },
                {
                    data: 'ifsc_prefix_col',
                    name: 'ifsc_prefix'
                },
                {
                    data: 'status_badge',
                    name: 'is_active',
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
            searchTimer = setTimeout(() => {
                masterBanksTable.search(val).draw();
            }, 250);
        });

        $('#customExcelBtn').on('click', function() {
            masterBanksTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('ba.banks.export.pdf') }}";
        });

        $('#addMasterBankModal').on('show.bs.modal', function() {
            $('#addMasterBankForm')[0].reset();
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
        });

        $('#add_short_code, #edit_short_code').on('input', function() {
            $(this).val(String($(this).val() || '').toUpperCase());
        });

        $('.ifsc-prefix-input').on('input', function() {
            const cleaned = String($(this).val() || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase().substring(0, 5);
            $(this).val(cleaned);
            $(this).removeClass('is-invalid');
            const errId = $(this).attr('id') === 'add_ifsc_prefix' ? '#add_ifsc_prefix_error' : '#edit_ifsc_prefix_error';
            $(errId).text('');
        });

        $('#add_ifsc_prefix').on('blur', function() {
            validateIfscPrefixInput('#add_ifsc_prefix', '#add_ifsc_prefix_error', true);
        });

        $('#edit_ifsc_prefix').on('blur', function() {
            validateIfscPrefixInput('#edit_ifsc_prefix', '#edit_ifsc_prefix_error', true);
        });

        $('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            const nameAttr = $(this).attr('name');
            if (nameAttr && nameAttr !== 'ifsc_prefix') {
                $('#add_' + nameAttr + '_error').html('');
                $('#edit_' + nameAttr + '_error').html('');
            }
        });

        $('#addMasterBankForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!validateIfscPrefixInput('#add_ifsc_prefix', '#add_ifsc_prefix_error', true)) return;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

            const btn = $('#saveMasterBankBtn');
            btn.prop('disabled', true).text('Saving...');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: "{{ route('ba.banks.store') }}",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Bank');
                    $('#addMasterBankModal').modal('hide');
                    $('#addMasterBankForm')[0].reset();
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    masterBanksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Bank');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error saving bank.');
                    }
                }
            });
        });

        $(document).on('click', '.editBankBtn', function() {
            $('#edit_master_bank_id').val($(this).data('id'));
            $('#edit_bank_name').val($(this).data('name'));
            $('#edit_short_code').val($(this).data('short_code'));
            $('#edit_ifsc_prefix').val(String($(this).data('ifsc_prefix') || '').toUpperCase());
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            $('#editMasterBankModal').modal('show');
        });

        $('#editMasterBankForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!validateIfscPrefixInput('#edit_ifsc_prefix', '#edit_ifsc_prefix_error', true)) return;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

            const id = $('#edit_master_bank_id').val();
            const btn = $('#updateMasterBankBtn');
            btn.prop('disabled', true).text('Updating...');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: "{{ route('ba.banks.update', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Update Bank');
                    $('#editMasterBankModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    masterBanksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update Bank');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error updating bank.');
                    }
                }
            });
        });

        $(document).on('change', '.bank-status-toggle', function() {
            const toggle = $(this);
            const id = toggle.data('id');
            const isActive = toggle.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('ba.banks.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    is_active: isActive,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    masterBanksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    toggle.prop('checked', !isActive);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('masterBanksTable').closest('.card-soft'), xhr, 'Error updating status.');
                    }
                }
            });
        });

        $(document).on('click', '.deleteBankBtn', function() {
            $('#delete_master_bank_id').val($(this).data('id'));
            $('#deleteMasterBankModal').modal('show');
        });

        $('#confirmDeleteMasterBankBtn').on('click', function() {
            const id = $('#delete_master_bank_id').val();
            const btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ route('ba.banks.destroy', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#deleteMasterBankModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    masterBanksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('deleteMasterBankModal'), xhr, 'Error deleting bank.');
                    }
                }
            });
        });
    });
</script>
@endsection