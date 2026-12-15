@extends('ba.layouts.app')

@section('content')
<style>
    /* Hide default DataTables top controls so Excel/PDF never flash above table on refresh */
    #bankAccountsTable_wrapper .dt-buttons,
    #bankAccountsTable_wrapper .dataTables_filter {
        display: none !important;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-bank text-primary me-1" aria-hidden="true"></i>Bank Accounts</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search bank or account..." aria-label="Search bank accounts">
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
                    <button type="button" class="btn view-page-action" id="openAddAccountModalBtn" title="Add New Bank Account"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add New Bank Account</button>
                </div>
            </header>
            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="bankAccountsTable">
                        <thead>
                            <tr>
                                <th>Bank & Branch</th>
                                <th>Account Details</th>
                                <th>Opening Balance</th>
                                <th>Current Balance</th>
                                <th>Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add / Edit Bank Account Modal -->
<div class="modal fade" id="bankAccountModal" tabindex="-1" aria-labelledby="bankAccountModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="bankAccountForm" novalidate>
                @csrf
                <input type="hidden" id="account_id" name="account_id">
                <input type="hidden" id="form_method" value="POST">

                <div class="modal-header">
                    <h5 class="modal-title" id="bankAccountModalTitle">Add Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="bank_name">Bank Name*</label>
                            <select class="form-select" id="bank_name" name="bank_name" required>
                                <option value="">Select bank...</option>
                                @foreach($masterBanks ?? [] as $mbank)
                                <option value="{{ $mbank->name }}" data-ifsc-prefix="{{ $mbank->ifsc_prefix ?? '' }}">
                                    {{ $mbank->name }}{{ $mbank->short_code ? ' (' . $mbank->short_code . ')' : '' }}
                                </option>
                                @endforeach
                            </select>
                            <small class="text-danger error" id="bank_name_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="account_holder_name">Account Holder Name*</label>
                            <input type="text" class="form-control" id="account_holder_name" name="account_holder_name" placeholder="Company or holder name" required>
                            <small class="text-danger error" id="account_holder_name_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="account_number">Account Number*</label>
                            <input type="text" class="form-control" id="account_number" name="account_number" placeholder="Enter account number" required>
                            <small class="text-danger error" id="account_number_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="ifsc_code">IFSC Code</label>
                            <input type="text" class="form-control text-uppercase" id="ifsc_code" name="ifsc_code" maxlength="11">
                            <small class="form-text text-muted d-block mt-1">11 characters; 5th character must be 0.</small>
                            <small class="text-danger error d-block" id="ifsc_code_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="branch_name">Branch Name</label>
                            <input type="text" class="form-control" id="branch_name" name="branch_name" placeholder="Branch location">
                            <small class="text-danger error" id="branch_name_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="account_type">Account Type</label>
                            <select class="form-select" id="account_type" name="account_type">
                                <option value="">Select type...</option>
                                <option value="1">Current</option>
                                <option value="2">Savings</option>
                                <option value="3">Overdraft (OD)</option>
                            </select>
                            <small class="text-danger error" id="account_type_error"></small>
                        </div>

                        <div class="col-md-6" id="openingBalanceWrap">
                            <label class="form-label fw-semibold small" for="opening_balance">Opening Balance (₹)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="opening_balance" name="opening_balance" value="0.00">
                            <small class="text-danger error" id="opening_balance_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="status">Status*</label>
                            <select class="form-select" id="status" name="status">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <small class="text-danger error" id="status_error"></small>
                        </div>

                        <div class="col-md-12">
                            <div class="form-check mt-1">
                                <input class="form-check-input" type="checkbox" id="is_default" name="is_default" value="1">
                                <label class="form-check-label fw-semibold small" for="is_default">
                                    Set as Default Bank Account for this company
                                </label>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold small" for="notes">Notes / Remarks</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Optional notes..."></textarea>
                            <small class="text-danger error" id="notes_error"></small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="saveAccountBtn" style="background-color: #334e68; color: #fff; border: none;">Save Account</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-labelledby="deleteAccountModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteAccountModalTitle"><i class="bi bi-exclamation-circle text-danger me-2" aria-hidden="true"></i>Are you sure?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0">This bank account will be deleted permanently.</p>
                <input type="hidden" id="delete_account_id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteAccountBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    let bankAccountsTable;
    const IFSC_PATTERN = /^[A-Z]{4}0[A-Z0-9]{6}$/;

    function validateIfscInput(showError = true) {
        const $input = $('#ifsc_code');
        const $error = $('#ifsc_code_error');
        const cleaned = String($input.val() || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase().substring(0, 11);
        $input.val(cleaned);

        if (!cleaned) {
            $input.removeClass('is-invalid');
            if (showError) $error.text('');
            return true;
        }

        if (!IFSC_PATTERN.test(cleaned)) {
            if (showError) {
                $input.addClass('is-invalid');
                $error.text('IFSC must be 11 characters with 5th character as 0.');
            }
            return false;
        }

        $input.removeClass('is-invalid');
        $error.text('');
        return true;
    }

    $(document).ready(function() {
        bankAccountsTable = $('#bankAccountsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('ba.company-accounts.datatable') }}"
            },
            dom: 'Bfrtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4],
                    format: {
                        body: function(data, row, column, node) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'bank_details',
                    name: 'bank_name'
                },
                {
                    data: 'account_info',
                    name: 'account_number'
                },
                {
                    data: 'opening_bal_formatted',
                    name: 'opening_balance'
                },
                {
                    data: 'current_bal_formatted',
                    name: 'current_balance'
                },
                {
                    data: 'status_badge',
                    name: 'status'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                }
            ]
        });

        let searchTimer;
        $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                bankAccountsTable.search(val).draw();
            }, 250);
        });

        $('#customExcelBtn').on('click', function() {
            bankAccountsTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('ba.company-accounts.export.pdf') }}";
        });

        $('#ifsc_code').on('input', function() {
            const cleaned = String($(this).val() || '').replace(/[^a-zA-Z0-9]/g, '').toUpperCase().substring(0, 11);
            $(this).val(cleaned);
            $(this).removeClass('is-invalid');
            $('#ifsc_code_error').text('');
        });

        $('#ifsc_code').on('blur', function() {
            validateIfscInput(true);
        });

        $(document).on('change', '#bank_name', function() {
            const prefix = String($(this).find('option:selected').data('ifsc-prefix') || '').trim().toUpperCase();
            const $ifscInput = $('#ifsc_code');
            const currentIfsc = String($ifscInput.val() || '').trim().toUpperCase();

            if (prefix && (!currentIfsc || currentIfsc.length <= 5 || !currentIfsc.startsWith(prefix))) {
                $ifscInput.val(prefix).removeClass('is-invalid');
                $('#ifsc_code_error').text('');
            }
        });

        function clearAccountForm() {
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            $('#bank_name').find('option[data-custom-bank="1"]').remove();
            $('#bankAccountForm')[0].reset();
            $('#account_id').val('');
            $('#form_method').val('POST');
            $('#bank_name').val('');
            $('#account_type').val('');
            $('#status').val('1');
            $('#is_default').prop('checked', false);
        }

        $('#openAddAccountModalBtn').on('click', function() {
            clearAccountForm();
            $('#bankAccountModalTitle').text('Add Bank Account');
            $('#saveAccountBtn').text('Save Account');
            $('#openingBalanceWrap').show();
            $('#bankAccountModal').modal('show');
        });

        $(document).on('click', '.editAccountBtn', function() {
            clearAccountForm();
            let btn = $(this);
            const bankName = String(btn.data('bank_name') || '');
            const $bankSelect = $('#bank_name');

            if (bankName && !$bankSelect.find('option').toArray().some(opt => opt.value === bankName)) {
                $bankSelect.append($('<option>', {
                    value: bankName,
                    text: bankName,
                    'data-custom-bank': '1'
                }));
            }

            $('#bankAccountModalTitle').text('Edit Bank Account');
            $('#saveAccountBtn').text('Update Account');
            $('#form_method').val('PUT');
            $('#account_id').val(btn.data('id'));
            $bankSelect.val(bankName);
            $('#account_holder_name').val(btn.data('account_holder_name'));
            $('#account_number').val(btn.data('account_number'));
            $('#ifsc_code').val(btn.data('ifsc_code'));
            $('#branch_name').val(btn.data('branch_name'));
            $('#account_type').val(btn.data('account_type') ? String(btn.data('account_type')) : '');
            $('#status').val(btn.data('status'));
            $('#notes').val(btn.data('notes'));
            $('#is_default').prop('checked', Number(btn.data('is_default')) === 1);

            $('#openingBalanceWrap').hide();
            $('#bankAccountModal').modal('show');
        });

        $('#bankAccountForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!validateIfscInput(true)) return;
            if (!formValidation.validate(form)) return;
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            let method = $('#form_method').val();
            let accountId = $('#account_id').val();
            let url = method === 'PUT' ?
                "{{ route('ba.company-accounts.update', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(accountId)) :
                "{{ route('ba.company-accounts.store') }}";

            let accountTypeVal = $('#account_type').val();

            let formData = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                bank_name: $('#bank_name').val(),
                account_holder_name: $('#account_holder_name').val(),
                account_number: $('#account_number').val(),
                ifsc_code: $('#ifsc_code').val(),
                branch_name: $('#branch_name').val(),
                account_type: accountTypeVal !== '' ? Number(accountTypeVal) : '',
                status: $('#status').val(),
                is_default: $('#is_default').is(':checked') ? 1 : 0,
                notes: $('#notes').val()
            };

            if (method === 'POST') {
                formData.opening_balance = $('#opening_balance').val() || 0;
            } else {
                formData._method = 'PUT';
            }

            let btn = $('#saveAccountBtn');
            btn.prop('disabled', true).text(method === 'PUT' ? 'Updating...' : 'Saving...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                success: function(response) {
                    btn.prop('disabled', false).text(method === 'PUT' ? 'Update Account' : 'Save Account');
                    $('#nms-loader-overlay').removeClass('active');

                    if (response.status === 'success') {
                        $('#bankAccountModal').modal('hide');
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        bankAccountsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text(method === 'PUT' ? 'Update Account' : 'Save Account');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error saving bank account.');
                }
            });
        });

        $(document).on('click', '.deleteAccountBtn', function() {
            $('#delete_account_id').val($(this).data('id'));
            $('#deleteAccountModal').modal('show');
        });

        $('#confirmDeleteAccountBtn').on('click', function() {
            let id = $('#delete_account_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ route('ba.company-accounts.destroy', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    $('#deleteAccountModal').modal('hide');

                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        bankAccountsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(document.getElementById('bankAccountsTable').closest('.card-soft'), response.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(document.getElementById('deleteAccountModal'), xhr, 'Error deleting bank account.');
                }
            });
        });
    });
</script>
@endsection