@extends('shared.layouts.app')

@section('content')
<style>
    /* Hide default DataTables top controls so Excel/PDF never flash above table on refresh */
    #userBanksTable_wrapper .dt-buttons,
    #userBanksTable_wrapper .dataTables_filter {
        display: none !important;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-credit-card text-primary me-1" aria-hidden="true"></i>User Bank Details</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search user, bank or UPI..." aria-label="Search user bank details">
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
                    <button type="button" title="Add Bank Details" class="btn view-page-action" id="openAddBankModalBtn" data-bs-toggle="modal" data-bs-target="#addBankModal">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Bank Details
                    </button>
                </div>
            </header>

            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="userBanksTable">
                        <thead>
                            <tr>
                                <th>User Info</th>
                                <th>Holder Name</th>
                                <th>Bank Details</th>
                                <th>UPI Information</th>
                                <th class="text-center">Proof</th>
                                <th class="text-center">Verified</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ADD MODAL -->
<div class="modal fade" id="addBankModal" tabindex="-1" aria-labelledby="addBankModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form id="addBankForm" novalidate enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-bank fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="addBankModalTitle">Add User Bank &amp; UPI Details</h5>
                            <small class="text-muted">Store bank account, UPI details, and payment proof for a user.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select name="user_id" id="add_user_id" class="form-select" required>
                                    <option value="">Select User</option>
                                    @foreach($users as $user)
                                    @php
                                    $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'User');
                                    $phoneStr = $user->phone ? ' - ' . $user->phone : '';
                                    @endphp
                                    <option value="{{ $user->id }}" data-holder-name="{{ e($fullName) }}">{{ $fullName }}{{ $phoneStr }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="add_user_id">Select User*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_user_id_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select name="submission_type" id="add_submission_type" class="form-select submission-type-select" required>
                                    <option value="3" selected>Both (Bank &amp; UPI)</option>
                                    <option value="1">Bank Details Only</option>
                                    <option value="2">UPI Details Only</option>
                                </select>
                                <label class="form-label-joint" for="add_submission_type">Submission Type*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_submission_type_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control bank-req" name="account_holder_name" id="add_account_holder_name" placeholder=" ">
                                <label class="form-label-joint" for="add_account_holder_name">Account Holder Name <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_account_holder_name_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <select name="bank_name" id="add_bank_name" class="form-select bank-req master-bank-select" data-ifsc-target="#add_ifsc_code">
                                    <option value="">Select Bank</option>
                                    @foreach($masterBanks ?? [] as $mbank)
                                    <option value="{{ $mbank->name }}" data-ifsc-prefix="{{ $mbank->ifsc_prefix ?? '' }}">
                                        {{ $mbank->name }}{{ $mbank->short_code ? ' (' . $mbank->short_code . ')' : '' }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="add_bank_name">Bank Name <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_bank_name_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control bank-req" name="account_number" id="add_account_number" placeholder=" ">
                                <label class="form-label-joint" for="add_account_number">Account Number <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_account_number_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control bank-req text-uppercase" name="ifsc_code" id="add_ifsc_code" placeholder=" " maxlength="11">
                                <label class="form-label-joint" for="add_ifsc_code">IFSC Code <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_ifsc_code_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="branch_name" id="add_branch_name" placeholder=" ">
                                <label class="form-label-joint" for="add_branch_name">Branch Name</label>
                            </div>
                        </div>
                        <div class="col-md-6 upi-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="upi_number" id="add_upi_number" placeholder=" ">
                                <label class="form-label-joint" for="add_upi_number">UPI Number (Mobile)</label>
                            </div>
                        </div>
                        <div class="col-md-12 upi-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control upi-req" name="upi_id" id="add_upi_id" placeholder=" ">
                                <label class="form-label-joint" for="add_upi_id">UPI ID (VPA) <span class="upi-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="add_upi_id_error"></small>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-muted small mb-1" for="add_bank_proof">Passbook / Cancelled Cheque (Image or PDF)</label>
                            <input type="file" class="form-control" name="bank_proof" id="add_bank_proof" accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-danger error mt-1 d-block" id="add_bank_proof_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="saveBankBtn" style="background-color: #334e68; color: #fff; border: none;">Save Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editBankModal" tabindex="-1" aria-labelledby="editBankModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <form id="editBankForm" novalidate enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_bank_id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-pencil-square fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="editBankModalTitle">Edit Bank &amp; UPI Details</h5>
                            <small class="text-muted">Update user bank account, UPI details, or proof document.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select name="user_id" id="edit_user_id" class="form-select" required>
                                    <option value="">Select User</option>
                                    @foreach($users as $user)
                                    @php
                                    $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'User');
                                    $phoneStr = $user->phone ? ' - ' . $user->phone : '';
                                    @endphp
                                    <option value="{{ $user->id }}">{{ $fullName }}{{ $phoneStr }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="edit_user_id">Select User*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_user_id_error"></small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select name="submission_type" id="edit_submission_type" class="form-select submission-type-select" required>
                                    <option value="3">Both (Bank &amp; UPI)</option>
                                    <option value="1">Bank Details Only</option>
                                    <option value="2">UPI Details Only</option>
                                </select>
                                <label class="form-label-joint" for="edit_submission_type">Submission Type*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_submission_type_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control bank-req" name="account_holder_name" id="edit_account_holder_name" placeholder=" ">
                                <label class="form-label-joint" for="edit_account_holder_name">Account Holder Name <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_account_holder_name_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <select name="bank_name" id="edit_bank_name" class="form-select bank-req master-bank-select" data-ifsc-target="#edit_ifsc_code">
                                    <option value="">Select Bank</option>
                                    @foreach($masterBanks ?? [] as $mbank)
                                    <option value="{{ $mbank->name }}" data-ifsc-prefix="{{ $mbank->ifsc_prefix ?? '' }}">
                                        {{ $mbank->name }}{{ $mbank->short_code ? ' (' . $mbank->short_code . ')' : '' }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="edit_bank_name">Bank Name <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_bank_name_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control bank-req" name="account_number" id="edit_account_number" placeholder=" ">
                                <label class="form-label-joint" for="edit_account_number">Account Number <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_account_number_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control bank-req text-uppercase" name="ifsc_code" id="edit_ifsc_code" placeholder=" " maxlength="11">
                                <label class="form-label-joint" for="edit_ifsc_code">IFSC Code <span class="bank-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_ifsc_code_error"></small>
                        </div>
                        <div class="col-md-6 bank-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="branch_name" id="edit_branch_name" placeholder=" ">
                                <label class="form-label-joint" for="edit_branch_name">Branch Name</label>
                            </div>
                        </div>
                        <div class="col-md-6 upi-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="upi_number" id="edit_upi_number" placeholder=" ">
                                <label class="form-label-joint" for="edit_upi_number">UPI Number</label>
                            </div>
                        </div>
                        <div class="col-md-12 upi-field-wrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control upi-req" name="upi_id" id="edit_upi_id" placeholder=" ">
                                <label class="form-label-joint" for="edit_upi_id">UPI ID (VPA) <span class="upi-star">*</span></label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="edit_upi_id_error"></small>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label text-muted small mb-1" for="edit_bank_proof">Update Passbook / Cancelled Cheque (Optional)</label>
                            <input type="file" class="form-control" name="bank_proof" id="edit_bank_proof" accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-danger error mt-1 d-block" id="edit_bank_proof_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="updateBankBtn" style="background-color: #334e68; color: #fff; border: none;">Update Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- DELETE MODAL -->
<div class="modal fade" id="deleteBankModal" tabindex="-1" aria-labelledby="deleteBankModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteBankModalTitle">Delete Bank Record?</h5>
                        <small class="text-muted">This action cannot be undone.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">This bank record will be deleted permanently.</p>
                <input type="hidden" id="delete_bank_id">
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteBankBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let banksTable;

    $(document).ready(function() {
        banksTable = $('#userBanksTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('ba.user-accounts.datatable') }}",
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 5],
                    format: {
                        body: function(data, row, column) {
                            if (column === 5) {
                                return /checked/i.test(data || '') ? 'Verified' : 'Unverified';
                            }
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'user_info',
                    name: 'user_id'
                },
                {
                    data: 'holder_name',
                    name: 'account_holder_name'
                },
                {
                    data: 'bank_info',
                    name: 'bank_name'
                },
                {
                    data: 'upi_info',
                    name: 'upi_id'
                },
                {
                    data: 'proof_col',
                    name: 'bank_proof',
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'status_badge',
                    name: 'is_verified',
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

        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                banksTable.search(val).draw();
            }, 250);
        });

        $('#customExcelBtn').on('click', function() {
            banksTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('ba.user-accounts.export.pdf') }}";
        });

        $(document).on('change', '.master-bank-select', function() {
            const prefix = String($(this).find('option:selected').data('ifsc-prefix') || '').trim().toUpperCase();
            const ifscTarget = $(this).data('ifsc-target');
            if (!ifscTarget) return;

            const $ifscInput = $(ifscTarget);
            const currentIfsc = String($ifscInput.val() || '').trim().toUpperCase();

            if (prefix && (!currentIfsc || currentIfsc.length <= 5 || !currentIfsc.startsWith(prefix))) {
                $ifscInput.val(prefix).removeClass('is-invalid');
                $('#' + $ifscInput.attr('id') + '_error').html('');
            }
        });

        $(document).on('change', '#add_user_id', function() {
            const selectedOption = $(this).find('option:selected');
            const holderName = String(selectedOption.attr('data-holder-name') || '').trim();
            const holderInput = $('#add_account_holder_name');

            if (holderName) {
                holderInput.val(holderName).removeClass('is-invalid');
                $('#add_account_holder_name_error').html('');
            } else if (!$(this).val()) {
                holderInput.val('');
            }
        });

        $('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            let nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#add_' + nameAttr + '_error').html('');
                $('#edit_' + nameAttr + '_error').html('');
            }
        });

        // 1 = bank, 2 = upi, 3 = both
        function handleSubmissionTypeChange(formPrefix) {
            let val = Number($('#' + formPrefix + '_submission_type').val());

            if (val === 1) {
                $('.bank-req').attr('required', true);
                $('.bank-star').show();
                $('.upi-req').removeAttr('required');
                $('.upi-star').hide();
            } else if (val === 2) {
                $('.bank-req').removeAttr('required');
                $('.bank-star').hide();
                $('.upi-req').attr('required', true);
                $('.upi-star').show();
            } else {
                $('.bank-req').attr('required', true);
                $('.bank-star').show();
                $('.upi-req').attr('required', true);
                $('.upi-star').show();
            }
        }

        $(document).on('change', '#add_submission_type', function() {
            handleSubmissionTypeChange('add');
        });

        $(document).on('change', '#edit_submission_type', function() {
            handleSubmissionTypeChange('edit');
        });

        $('#openAddBankModalBtn').on('click', function() {
            const form = document.getElementById('addBankForm');
            form.reset();
            $('#add_submission_type').val('3');
            handleSubmissionTypeChange('add');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }
        });

        $('#addBankForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let formData = new FormData(this);
            let btn = $('#saveBankBtn');
            btn.prop('disabled', true).text('Saving...');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: "{{ route('ba.user-accounts.store') }}",
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Details');
                    $('#addBankModal').modal('hide');
                    $('#addBankForm')[0].reset();
                    handleSubmissionTypeChange('add');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    banksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Details');
                    formValidation.requestError(form, xhr, 'Error saving details.');
                }
            });
        });

        $(document).on('click', '.editBankBtn', function() {
            const form = document.getElementById('editBankForm');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }

            const bankName = String($(this).data('bank') || '');
            const $bankSelect = $('#edit_bank_name');
            $bankSelect.find('option[data-custom-bank="1"]').remove();
            if (bankName && !$bankSelect.find('option').toArray().some(opt => opt.value === bankName)) {
                $bankSelect.append($('<option>', {
                    value: bankName,
                    text: bankName,
                    'data-custom-bank': '1'
                }));
            }

            $('#edit_bank_id').val($(this).data('id'));
            $('#edit_user_id').val($(this).data('user_id'));
            $('#edit_submission_type').val($(this).data('subtype') || 3).trigger('change');
            $('#edit_account_holder_name').val($(this).data('holder'));
            $bankSelect.val(bankName);
            $('#edit_account_number').val($(this).data('account'));
            $('#edit_ifsc_code').val($(this).data('ifsc'));
            $('#edit_branch_name').val($(this).data('branch'));
            $('#edit_upi_number').val($(this).data('upino'));
            $('#edit_upi_id').val($(this).data('upiid'));
            $('#edit_bank_proof').val('');
            $('#editBankModal').modal('show');
        });

        $('#editBankForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            let id = $('#edit_bank_id').val();
            let formData = new FormData(this);
            let btn = $('#updateBankBtn');
            btn.prop('disabled', true).text('Updating...');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            $.ajax({
                url: "{{ route('ba.user-accounts.update', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: "POST",
                data: formData,
                contentType: false,
                processData: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Update Details');
                    $('#editBankModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    banksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update Details');
                    formValidation.requestError(form, xhr, 'Error updating details.');
                }
            });
        });

        $(document).on('change', '.verify-toggle', function() {
            let toggle = $(this);
            let id = toggle.data('id');
            let is_verified = toggle.is(':checked') ? 1 : 0;

            $.ajax({
                url: "{{ route('ba.user-accounts.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    is_verified: is_verified,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    banksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    toggle.prop('checked', !is_verified);
                    formValidation.requestError(document.getElementById('userBanksTable').closest('.card-soft'), xhr, 'Error updating status.');
                }
            });
        });

        $(document).on('click', '.deleteBankBtn', function() {
            $('#delete_bank_id').val($(this).data('id'));
            $('#deleteBankModal').modal('show');
        });

        $('#confirmDeleteBankBtn').on('click', function() {
            let id = $('#delete_bank_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ route('ba.user-accounts.destroy', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#deleteBankModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    banksTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    formValidation.requestError(document.getElementById('deleteBankModal'), xhr, 'Error deleting record.');
                }
            });
        });
    });
</script>
@endsection