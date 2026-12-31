@extends('shared.layouts.app')

@section('content')
<style>
    /* Hide default DataTables top controls so Excel/PDF never flash above table on refresh */
    #bankAccountsTable_wrapper .dt-buttons,
    #bankAccountsTable_wrapper .dataTables_filter {
        display: none !important;
    }

    /* Default Bank Account Switch Card */
    .ba-default-switch-card {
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

    .ba-default-switch-card:hover {
        border-color: #334e68;
        background: var(--bs-body-bg);
    }

    .ba-default-switch-card .form-check-input {
        width: 2.5rem;
        height: 1.25rem;
        margin: 0;
        cursor: pointer;
    }

    .ba-default-switch-card .form-check-input:checked {
        background-color: #334e68;
        border-color: #334e68;
    }

    /* Payment Mode Option Cards inside Payment Mode Modal */
    .ba-mode-option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.65rem 0.9rem;
        border: 1px solid var(--bs-border-color);
        border-radius: 10px;
        background: var(--bs-tertiary-bg);
        cursor: pointer;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .ba-mode-option:hover {
        border-color: #334e68;
        background: var(--bs-body-bg);
    }

    .ba-mode-option .form-check-input:checked {
        background-color: #334e68;
        border-color: #334e68;
    }

    /* Keep Select2 aligned with Bootstrap 5 form-select inside modal */
    #bankAccountModal .select2-container {
        width: 100% !important;
    }

    #bankAccountModal .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid var(--bs-border-color);
        border-radius: var(--bs-border-radius);
        display: flex;
        align-items: center;
        background-color: var(--bs-body-bg);
    }

    #bankAccountModal .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: var(--bs-body-color);
        line-height: normal;
        padding-left: 0.75rem;
        padding-right: 1.75rem;
        font-size: 0.875rem;
    }

    #bankAccountModal .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
        right: 8px;
    }

    #bankAccountModal .is-invalid+.select2-container--default .select2-selection--single {
        border-color: var(--bs-danger);
    }

    #bankAccountModal .select2-dropdown {
        z-index: 1065;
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
                                <th>Bank &amp; Branch</th>
                                <th>Account Details</th>
                                <th>Opening Balance</th>
                                <th>Current Balance</th>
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

<!-- Add / Edit Bank Account Modal (data-bs-focus="false" prevents Bootstrap 5 from stealing Select2 search focus) -->
<div class="modal fade" id="bankAccountModal" tabindex="-1" data-bs-focus="false" aria-labelledby="bankAccountModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="bankAccountForm" novalidate>
                @csrf
                <input type="hidden" id="account_id" name="account_id">
                <input type="hidden" id="form_method" value="POST">
                <input type="hidden" id="is_system_default_flag" value="0">

                <div class="modal-header">
                    <h5 class="modal-title" id="bankAccountModalTitle">Add Bank Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-info py-2 px-3 small d-none mb-3" id="systemCashNotice">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                        This is the company's default cash account. You can update its display name, holder name, and notes; account number and cash type are locked.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small" for="bank_name">Bank / Cash Account Name*</label>
                            <select class="form-select" id="bank_name" name="bank_name" data-placeholder="Search &amp; select bank..." required>
                                <option value="">Search &amp; select bank...</option>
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

                        <div class="col-md-6" id="ifscFieldWrap">
                            <label class="form-label fw-semibold small" for="ifsc_code">IFSC Code</label>
                            <input type="text" class="form-control text-uppercase" id="ifsc_code" name="ifsc_code" maxlength="11">
                            <small class="form-text text-muted d-block mt-1">11 characters; 5th character must be 0.</small>
                            <small class="text-danger error d-block" id="ifsc_code_error"></small>
                        </div>

                        <div class="col-md-6" id="branchFieldWrap">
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
                                <option value="4" class="d-none" id="cashAccountTypeOption">Cash</option>
                            </select>
                            <small class="text-danger error" id="account_type_error"></small>
                        </div>

                        <div class="col-md-12" id="openingBalanceWrap">
                            <label class="form-label fw-semibold small" for="opening_balance">Opening Balance (₹)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="opening_balance" name="opening_balance" value="0.00">
                            <small class="text-danger error" id="opening_balance_error"></small>
                        </div>

                        <div class="col-md-12">
                            <label class="ba-default-switch-card" for="is_default">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                                        <i class="bi bi-star-fill" aria-hidden="true"></i>
                                    </span>
                                    <span>
                                        <span class="d-block fw-semibold small text-dark">Set as Default Bank Account for this company</span>
                                        <small class="text-muted d-block">Used as the primary account for receipts and settlements.</small>
                                    </span>
                                </span>
                                <span class="form-check form-switch m-0 p-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="is_default" name="is_default" value="1">
                                </span>
                            </label>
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

<!-- Record Bank Transaction Modal -->
<div class="modal fade" id="recordAccountTxModal" tabindex="-1" aria-labelledby="recordAccountTxModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="recordAccountTxForm" novalidate>
                @csrf
                <input type="hidden" id="rtx_account_id" name="account_id">
                <input type="hidden" id="rtx_is_system_default" value="0">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="recordAccountTxModalTitle">
                            <i class="bi bi-arrow-left-right text-primary me-1" aria-hidden="true"></i>Record Bank Transaction
                        </h5>
                        <small class="text-muted" id="rtx_account_subtitle"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <div class="alert alert-light border py-2 px-3 small d-none mb-3" id="rtxPersonalUseHint">
                        <i class="bi bi-person-check text-primary me-1" aria-hidden="true"></i>
                        Personal Use recorded as a ledger entry so cash/bank balance and audit notes stay clear.
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6" id="rtxTypeWrap">
                            <label class="form-label fw-semibold small" for="rtx_type">Entry Type*</label>
                            <select class="form-select" id="rtx_type" name="type" required>
                                <option value="">Select Entry Type...</option>
                                <option value="{{ \App\Models\BaTransaction::TYPE_CREDIT }}">Credit (+ Money In)</option>
                                <option value="{{ \App\Models\BaTransaction::TYPE_DEBIT }}">Debit (- Money Out / Withdraw)</option>
                            </select>
                            <small class="text-danger error" id="type_error"></small>
                        </div>

                        <div class="col-md-6" id="rtxPaymentModeWrap">
                            <label class="form-label fw-semibold small" for="rtx_payment_mode">Payment Mode*</label>
                            <select class="form-select" id="rtx_payment_mode" name="payment_mode" required>
                                <option value="">Select Payment Mode...</option>
                            </select>
                            <small class="text-muted d-block mt-1" id="rtx_mode_hint"></small>
                            <small class="text-danger error" id="payment_mode_error"></small>
                        </div>

                        <div class="col-md-12 d-none" id="rtxDeductCashWrap">
                            <label class="ba-default-switch-card" for="rtx_deduct_from_cash">
                                <span class="d-flex align-items-center gap-2">
                                    <span class="rounded bg-warning-subtle text-dark p-2 d-flex align-items-center justify-content-center">
                                        <i class="bi bi-cash-stack" aria-hidden="true"></i>
                                    </span>
                                    <span>
                                        <span class="d-block fw-semibold small text-dark">Deduct from Default Cash Account (Cash in Hand)</span>
                                        <small class="text-muted d-block">Check if this cash is coming from company cash. Leave unchecked if deposited directly into the bank.</small>
                                    </span>
                                </span>
                                <span class="form-check form-switch m-0 p-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="rtx_deduct_from_cash" name="deduct_from_cash" value="1">
                                </span>
                            </label>
                            <small class="text-danger error d-block mt-1" id="deduct_from_cash_error"></small>
                        </div>

                        <div class="col-md-6" id="rtxPurposeWrap">
                            <label class="form-label fw-semibold small" for="rtx_purpose">Category / Purpose*</label>
                            <input type="text" class="form-control" id="rtx_purpose" name="purpose" list="rtxPurposeSuggestions" maxlength="150" placeholder="e.g. PS Receipt, Temporary Udhaar, Cash Deposit..." required>
                            <datalist id="rtxPurposeSuggestions"></datalist>
                            <small class="text-danger error" id="purpose_error"></small>
                        </div>

                        <div class="col-md-6" id="rtxAmountWrap">
                            <label class="form-label fw-semibold small" for="rtx_amount">Amount (₹)*</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="rtx_amount" name="amount" required>
                            <small class="text-danger error" id="amount_error"></small>
                        </div>

                        <div class="col-md-6 rtx-extra-field d-none" id="rtxDateWrap">
                            <label class="form-label fw-semibold small" for="rtx_transaction_date" id="rtx_date_label">Transaction Date*</label>
                            <input type="date" class="form-control" id="rtx_transaction_date" name="transaction_date" value="{{ now()->toDateString() }}">
                            <small class="text-danger error" id="transaction_date_error"></small>
                        </div>

                        <div class="col-md-6 rtx-extra-field d-none" id="rtxRefWrap">
                            <label class="form-label fw-semibold small" for="rtx_reference_no" id="rtx_reference_label">Reference No</label>
                            <input type="text" class="form-control" id="rtx_reference_no" name="reference_no" placeholder="UTR / Cheque / Transaction ID">
                            <small class="text-danger error" id="reference_no_error"></small>
                        </div>

                        <div class="col-md-6 d-none" id="rtxPartyWrap">
                            <label class="form-label fw-semibold small" for="rtx_party_name" id="rtx_party_label">Person / Lender Name</label>
                            <input type="text" class="form-control" id="rtx_party_name" name="party_name" placeholder="Optional party / lender name">
                            <small class="text-danger error" id="party_name_error"></small>
                        </div>

                        <div class="col-md-6 rtx-extra-field d-none" id="rtxDueDateWrap">
                            <label class="form-label fw-semibold small" for="rtx_due_date">Return / Due Date</label>
                            <input type="date" class="form-control" id="rtx_due_date" name="due_date">
                            <small class="text-danger error" id="due_date_error"></small>
                        </div>

                        <div class="col-md-12" id="rtxNotesWrap">
                            <label class="form-label fw-semibold small" for="rtx_notes">Notes / Remarks</label>
                            <textarea class="form-control" id="rtx_notes" name="notes" rows="2" placeholder="Optional details..."></textarea>
                            <small class="text-danger error" id="notes_error"></small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="saveAccountTxBtn" style="background-color: #334e68; color: #fff; border: none;">Save Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Separate Payment Mode Modal -->
<div class="modal fade" id="paymentModeModal" tabindex="-1" aria-labelledby="paymentModeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="paymentModeForm" novalidate>
                @csrf
                <input type="hidden" id="pm_account_id" name="account_id">

                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0" id="paymentModeModalTitle">
                            <i class="bi bi-wallet2 text-primary me-1" aria-hidden="true"></i>Manage Payment Modes
                        </h5>
                        <small class="text-muted" id="pm_account_subtitle"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <p class="text-muted small mb-3">Select which payment modes are allowed for this bank account.</p>

                    <div class="d-flex flex-column gap-2">
                        @foreach($availablePaymentModes ?? \App\Models\BaPaymentMode::AVAILABLE_MODES as $modeKey => $modeLabel)
                        @php $modeSlug = \Illuminate\Support\Str::slug($modeKey); @endphp
                        <label class="ba-mode-option" for="pm_opt_{{ $modeSlug }}">
                            <span class="fw-semibold small text-dark">{{ $modeLabel }}</span>
                            <input class="form-check-input m-0 pm-mode-checkbox" type="checkbox" name="payment_modes[]" id="pm_opt_{{ $modeSlug }}" value="{{ $modeKey }}">
                        </label>
                        @endforeach
                    </div>

                    <small class="text-danger error d-block mt-2" id="payment_modes_error"></small>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn" id="savePaymentModesBtn" style="background-color: #334e68; color: #fff; border: none;">Save Modes</button>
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
    let currentAccountSavedModes = [];
    const IFSC_PATTERN = /^[A-Z]{4}0[A-Z0-9]{6}$/;
    const TODAY_DATE_STR = "{{ now()->toDateString() }}";
    const CREDIT_TYPE_VAL = "{{ \App\Models\BaTransaction::TYPE_CREDIT }}";
    const DEBIT_TYPE_VAL = "{{ \App\Models\BaTransaction::TYPE_DEBIT }}";

    const ALL_RTX_MODES = {
        '1': 'Cash',
        '2': 'UPI',
        '3': 'Bank Transfer',
        '4': 'Cheque'
    };

    const RTX_PURPOSES_BY_TYPE = {
        [String(CREDIT_TYPE_VAL)]: [
            'Project Site Receipt (PS)',
            'Temporary Udhaar',
            'Cash Deposit',
            'Owner Capital Added',
            'Vendor / Deposit Refund',
            'Bank Interest / Refund'
        ],
        [String(DEBIT_TYPE_VAL)]: [
            'Cash Withdrawal',
            'Petrol / Site Expense',
            'Personal Use',
            'Udhaar Repaid',
            'Internal Account Transfer',
            'Material / Local Purchase',
            'Vehicle / Machinery Maintenance',
            'Office / Utility Bill',
            'Bank Charges / EMI'
        ]
    };

    function initBankSelectSearch() {
        const $bankSelect = $('#bank_name');
        if (typeof $.fn.select2 !== 'function') return;

        if ($bankSelect.hasClass('select2-hidden-accessible')) {
            $bankSelect.select2('destroy');
        }

        $bankSelect.select2({
            dropdownParent: $('#bankAccountModal .modal-content'),
            placeholder: $bankSelect.data('placeholder') || 'Search & select bank...',
            allowClear: true,
            tags: true,
            width: '100%'
        });
    }

    function setBankSelectValue(value) {
        const $bankSelect = $('#bank_name');
        $bankSelect.val(value || '');
        if (typeof $.fn.select2 === 'function' && $bankSelect.hasClass('select2-hidden-accessible')) {
            $bankSelect.trigger('change.select2');
        }
    }

    function setSystemDefaultModalState(isSystemDefault) {
        $('#is_system_default_flag').val(isSystemDefault ? '1' : '0');
        $('#systemCashNotice').toggleClass('d-none', !isSystemDefault);
        $('#cashAccountTypeOption').toggleClass('d-none', !isSystemDefault);
        $('#account_number').prop('readonly', isSystemDefault);
        $('#account_type').prop('disabled', isSystemDefault);
        $('#ifscFieldWrap, #branchFieldWrap').toggleClass('d-none', isSystemDefault);
    }

    function validateIfscInput(showError = true) {
        if ($('#is_system_default_flag').val() === '1') {
            $('#ifsc_code').removeClass('is-invalid');
            $('#ifsc_code_error').text('');
            return true;
        }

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

    function populateRtxPaymentModesByType() {
        const typeVal = String($('#rtx_type').val() || '').trim();
        const isSystemDefault = $('#rtx_is_system_default').val() === '1';
        const $select = $('#rtx_payment_mode');
        const $hint = $('#rtx_mode_hint');
        const prevSelected = String($select.val() || '').trim();

        $select.empty();

        if (!typeVal) {
            $select.append('<option value="">Select Payment Mode...</option>');
            $hint.text('Select Entry Type first.');
            syncRtxFieldsByPaymentMode();
            return;
        }

        if (isSystemDefault) {
            $select.append('<option value="1">Cash</option>');
            $select.val('1');
            $hint.text('Cash mode is used for default cash account entries.');
            syncRtxFieldsByPaymentMode();
            return;
        }

        const isDebit = typeVal === String(DEBIT_TYPE_VAL);
        const normalizedSaved = Array.isArray(currentAccountSavedModes) ?
            currentAccountSavedModes.map(m => String(m).trim().toLowerCase()).filter(Boolean) : [];

        if (isDebit && normalizedSaved.length === 0) {
            $select.append('<option value=""></option>');
            $select.val('');
            $hint.text('No payment modes saved for this account. Configure them in Manage Payment Modes.');
            syncRtxFieldsByPaymentMode();
            return;
        }

        $select.append('<option value="">Select Payment Mode...</option>');

        let availableEntries = Object.entries(ALL_RTX_MODES);

        if (isDebit) {
            availableEntries = availableEntries.filter(([key, label]) => {
                return normalizedSaved.includes(String(key).toLowerCase()) ||
                    normalizedSaved.includes(String(label).toLowerCase());
            });
            $hint.text('Showing payment modes saved for this account.');
        } else {
            $hint.text('All payment modes available for incoming credit.');
        }

        availableEntries.forEach(([key, label]) => {
            $select.append($('<option>', {
                value: key,
                text: label
            }));
        });

        if (prevSelected && availableEntries.some(([k]) => String(k) === prevSelected)) {
            $select.val(prevSelected);
        } else {
            $select.val('');
        }

        syncRtxFieldsByPaymentMode();
    }

    function syncRtxPurposeByType(resetCurrentValue = false) {
        const typeVal = String($('#rtx_type').val() || CREDIT_TYPE_VAL);
        const list = RTX_PURPOSES_BY_TYPE[typeVal] || RTX_PURPOSES_BY_TYPE[String(CREDIT_TYPE_VAL)];
        const $datalist = $('#rtxPurposeSuggestions');
        const $purposeInput = $('#rtx_purpose');

        $datalist.empty();
        list.forEach(function(item) {
            $datalist.append($('<option>', {
                value: item
            }));
        });

        if (String(typeVal) === String(DEBIT_TYPE_VAL)) {
            $purposeInput.attr('placeholder', 'e.g. Cash Withdrawal, Petrol / Site Expense, Personal Use...');
        } else {
            $purposeInput.attr('placeholder', 'e.g. Project Site Receipt (PS), Temporary Udhaar, Cash Deposit...');
        }

        if (resetCurrentValue) {
            const currentVal = String($purposeInput.val() || '').trim();
            if (currentVal && !list.includes(currentVal)) {
                $purposeInput.val('');
            }
        }

        populateRtxPaymentModesByType();
    }

    function syncRtxFieldsByPaymentMode() {
        const typeVal = String($('#rtx_type').val() || '').trim();
        const modeVal = String($('#rtx_payment_mode').val() || '').trim();
        const isSystemDefault = $('#rtx_is_system_default').val() === '1';
        const purposeText = String($('#rtx_purpose').val() || '').toLowerCase();
        const isPersonalUse = purposeText.includes('personal use');
        const isUdhaar = purposeText.includes('udhaar') || purposeText.includes('loan');
        const canShowDeductCash = (!isSystemDefault && typeVal === String(CREDIT_TYPE_VAL) && modeVal === '1');

        $('#rtxDeductCashWrap').toggleClass('d-none', !canShowDeductCash);
        if (!canShowDeductCash) {
            $('#rtx_deduct_from_cash').prop('checked', false);
            $('#deduct_from_cash_error').text('');
        }

        $('#rtxPersonalUseHint').toggleClass('d-none', !isPersonalUse);

        if (!modeVal || modeVal === '1') {
            $('.rtx-extra-field').addClass('d-none');
            $('#rtx_transaction_date').val(TODAY_DATE_STR);
            $('#rtx_reference_no').val('');
            $('#rtx_due_date').val('');

            if (isPersonalUse || isUdhaar) {
                $('#rtxPartyWrap').removeClass('d-none');
                $('#rtx_party_label').text(isUdhaar ? 'Lender / Person Name' : 'Person Name (Optional)');
                $('#rtx_party_name').attr('placeholder', isUdhaar ? 'Person / lender name' : 'e.g. Admin / Self');
            } else {
                $('#rtxPartyWrap').addClass('d-none');
                $('#rtx_party_name').val('');
            }
            return;
        }

        $('#rtxDateWrap, #rtxRefWrap, #rtxPartyWrap').removeClass('d-none');
        if (!$('#rtx_transaction_date').val()) {
            $('#rtx_transaction_date').val(TODAY_DATE_STR);
        }

        if (modeVal === '2') {
            $('#rtx_date_label').text('Transaction Date*');
            $('#rtx_reference_label').text('UPI Ref / Transaction ID');
            $('#rtx_reference_no').attr('placeholder', 'Enter UPI Ref ID');
        } else if (modeVal === '4') {
            $('#rtx_date_label').text('Cheque Date*');
            $('#rtx_reference_label').text('Cheque No');
            $('#rtx_reference_no').attr('placeholder', 'Enter Cheque number');
        } else {
            $('#rtx_date_label').text('Transaction Date*');
            $('#rtx_reference_label').text('UTR / Reference No');
            $('#rtx_reference_no').attr('placeholder', 'Enter UTR / Reference number');
        }

        if (isUdhaar) {
            $('#rtx_party_label').text('Lender / Person Name');
            $('#rtx_party_name').attr('placeholder', 'Person / lender name');
            $('#rtxDueDateWrap').removeClass('d-none');
        } else {
            $('#rtx_party_label').text(isPersonalUse ? 'Person Name (Optional)' : 'Person / Party Name');
            $('#rtx_party_name').attr('placeholder', isPersonalUse ? 'e.g. Admin / Self' : 'Optional party / lender name');
            $('#rtxDueDateWrap').addClass('d-none');
            $('#rtx_due_date').val('');
        }
    }

    $(document).ready(function() {
        initBankSelectSearch();

        $(document).on('select2:open', '#bank_name', function() {
            const searchField = document.querySelector('#bankAccountModal .select2-search__field');
            if (searchField) {
                searchField.focus();
            }
        });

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
                            if (column === 4) {
                                return /checked/i.test(data || '') ? 'Active' : 'Inactive';
                            }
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
                    name: 'status',
                    className: 'text-center'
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

        $(document).on('click', '.recordTxBtn', function() {
            const btn = $(this);
            const accountId = btn.data('id');
            const label = btn.data('label') || '';
            const balance = parseFloat(btn.data('balance') || 0).toFixed(2);
            const isSystemDefault = Number(btn.data('is_system_default')) === 1;
            let modes = [];

            try {
                const raw = btn.attr('data-modes');
                modes = Array.isArray(raw) ? raw : JSON.parse(raw || '[]');
            } catch (_) {
                modes = [];
            }

            if (isSystemDefault && modes.length === 0) {
                modes = ['cash'];
            }

            currentAccountSavedModes = modes;

            $('#recordAccountTxForm')[0].reset();
            $('#recordAccountTxForm .error').html('');
            $('#recordAccountTxForm .form-control, #recordAccountTxForm .form-select').removeClass('is-invalid');
            $('#rtx_account_id').val(accountId);
            $('#rtx_is_system_default').val(isSystemDefault ? '1' : '0');
            $('#rtx_deduct_from_cash').prop('checked', false);
            $('#rtxDeductCashWrap').addClass('d-none');
            $('#rtxPersonalUseHint').addClass('d-none');
            $('#rtx_account_subtitle').text(`${label} — Balance: ₹ ${balance}`);
            $('#rtx_transaction_date').val(TODAY_DATE_STR);
            $('#rtx_type').val('');
            $('#rtx_payment_mode').val('');

            syncRtxPurposeByType(false);

            $('#recordAccountTxModal').modal('show');
        });

        $(document).on('change', '#rtx_type', function() {
            $(this).removeClass('is-invalid');
            $('#type_error').text('');
            syncRtxPurposeByType(true);
        });

        $(document).on('change', '#rtx_payment_mode', function() {
            $(this).removeClass('is-invalid');
            $('#payment_mode_error').text('');
            syncRtxFieldsByPaymentMode();
        });

        $(document).on('change', '#rtx_deduct_from_cash', function() {
            $('#deduct_from_cash_error').text('');
        });

        $(document).on('input change', '#rtx_purpose', function() {
            syncRtxFieldsByPaymentMode();
        });

        $('#recordAccountTxForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

            $('#recordAccountTxForm .error').html('');
            $('#recordAccountTxForm .form-control, #recordAccountTxForm .form-select').removeClass('is-invalid');

            const typeVal = String($('#rtx_type').val() || '').trim();
            if (!typeVal) {
                $('#rtx_type').addClass('is-invalid');
                $('#type_error').text('Please select an entry type.');
                return;
            }

            const paymentModeVal = String($('#rtx_payment_mode').val() || '').trim();
            if (!paymentModeVal) {
                $('#rtx_payment_mode').addClass('is-invalid');
                const isDebitWithoutModes = typeVal === String(DEBIT_TYPE_VAL) &&
                    (!Array.isArray(currentAccountSavedModes) || currentAccountSavedModes.length === 0);
                $('#payment_mode_error').text(
                    isDebitWithoutModes ?
                    'No payment modes configured for this account for Debit.' :
                    'Please select a payment mode.'
                );
                return;
            }

            const purposeVal = String($('#rtx_purpose').val() || '').trim();
            if (!purposeVal) {
                $('#rtx_purpose').addClass('is-invalid');
                $('#purpose_error').text('Category / Purpose is required.');
                return;
            }

            const accountId = $('#rtx_account_id').val();
            const btn = $('#saveAccountTxBtn');
            btn.prop('disabled', true).text('Saving...');
            $('#nms-loader-overlay').addClass('active');

            const url = "{{ route('ba.company-accounts.transactions.store', ['id' => '__id__']) }}"
                .replace('__id__', encodeURIComponent(accountId));

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    type: typeVal,
                    payment_mode: paymentModeVal,
                    deduct_from_cash: $('#rtx_deduct_from_cash').is(':checked') ? 1 : 0,
                    purpose: purposeVal,
                    amount: $('#rtx_amount').val(),
                    transaction_date: $('#rtx_transaction_date').val() || TODAY_DATE_STR,
                    reference_no: $('#rtx_reference_no').val(),
                    party_name: $('#rtx_party_name').val(),
                    due_date: $('#rtx_due_date').val(),
                    notes: $('#rtx_notes').val()
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Transaction');
                    $('#nms-loader-overlay').removeClass('active');

                    if (response.status === 'success') {
                        $('#recordAccountTxModal').modal('hide');
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        bankAccountsTable.ajax.reload(null, false);
                    } else if (typeof formValidation !== 'undefined') {
                        formValidation.formError(form, response.message || 'Could not save transaction.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Transaction');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error saving bank transaction.');
                    }
                }
            });
        });

        $(document).on('click', '.paymentModeBtn', function() {
            const btn = $(this);
            const accountId = btn.data('id');
            const label = btn.data('label') || '';
            let modes = [];

            try {
                const raw = btn.attr('data-modes');
                modes = Array.isArray(raw) ? raw : JSON.parse(raw || '[]');
            } catch (_) {
                modes = [];
            }

            $('#payment_modes_error').text('');
            $('#pm_account_id').val(accountId);
            $('#pm_account_subtitle').text(label);
            $('.pm-mode-checkbox').prop('checked', false);

            modes.forEach(function(mode) {
                $('.pm-mode-checkbox').filter(function() {
                    return $(this).val() === mode;
                }).prop('checked', true);
            });

            $('#paymentModeModal').modal('show');
        });

        $('#paymentModeForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            const accountId = $('#pm_account_id').val();
            const selectedModes = $('.pm-mode-checkbox:checked').map(function() {
                return $(this).val();
            }).get();

            $('#payment_modes_error').text('');
            const btn = $('#savePaymentModesBtn');
            btn.prop('disabled', true).text('Saving...');
            $('#nms-loader-overlay').addClass('active');

            const url = "{{ route('ba.company-accounts.payment-modes.update', ['id' => '__id__']) }}"
                .replace('__id__', encodeURIComponent(accountId));

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    payment_modes: selectedModes
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Modes');
                    $('#nms-loader-overlay').removeClass('active');

                    if (response.status === 'success') {
                        $('#paymentModeModal').modal('hide');
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        bankAccountsTable.ajax.reload(null, false);
                    } else if (typeof formValidation !== 'undefined') {
                        formValidation.formError(form, response.message || 'Could not update payment modes.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Modes');
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error updating payment modes.');
                    }
                }
            });
        });

        $(document).on('change', '.status-toggle', function() {
            const toggle = $(this);
            const id = toggle.data('id');
            const status = toggle.is(':checked') ? 1 : 0;
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ route('ba.company-accounts.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: '{{ csrf_token() }}'
                },
                success: function(response) {
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    bankAccountsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    toggle.prop('checked', !status);
                    $('#nms-loader-overlay').removeClass('active');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('bankAccountsTable').closest('.card-soft'), xhr, 'Error updating status.');
                    }
                }
            });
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
            $(this).removeClass('is-invalid');
            $('#bank_name_error').text('');

            if ($('#is_system_default_flag').val() === '1') return;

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
            setSystemDefaultModalState(false);
            setBankSelectValue('');
            $('#account_type').val('');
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
            const isSystemDefault = Number(btn.data('is_system_default')) === 1;
            const $bankSelect = $('#bank_name');

            if (bankName && !$bankSelect.find('option').toArray().some(opt => opt.value === bankName)) {
                $bankSelect.append($('<option>', {
                    value: bankName,
                    text: bankName,
                    'data-custom-bank': '1'
                }));
            }

            setSystemDefaultModalState(isSystemDefault);
            $('#bankAccountModalTitle').text(isSystemDefault ? 'Edit Default Cash Account' : 'Edit Bank Account');
            $('#saveAccountBtn').text('Update Account');
            $('#form_method').val('PUT');
            $('#account_id').val(btn.data('id'));
            setBankSelectValue(bankName);
            $('#account_holder_name').val(btn.data('account_holder_name'));
            $('#account_number').val(btn.data('account_number'));
            $('#ifsc_code').val(btn.data('ifsc_code'));
            $('#branch_name').val(btn.data('branch_name'));
            $('#account_type').val(btn.data('account_type') ? String(btn.data('account_type')) : '');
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
            let isSystemDefault = $('#is_system_default_flag').val() === '1';
            let url = method === 'PUT' ?
                "{{ route('ba.company-accounts.update', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(accountId)) :
                "{{ route('ba.company-accounts.store') }}";

            let accountTypeVal = $('#account_type').val();

            let formData = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                bank_name: $('#bank_name').val(),
                account_holder_name: $('#account_holder_name').val(),
                account_number: $('#account_number').val(),
                ifsc_code: isSystemDefault ? '' : $('#ifsc_code').val(),
                branch_name: isSystemDefault ? '' : $('#branch_name').val(),
                account_type: accountTypeVal !== '' ? Number(accountTypeVal) : '',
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