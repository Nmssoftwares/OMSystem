@extends('ba.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-arrow-left-right text-primary me-1" aria-hidden="true"></i>Bank Transactions</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="card-edge-filter-wrap">
                            <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Transactions">
                                <i class="bi bi-funnel-fill fs-5"></i>
                            </button>
                            <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 260px;">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1">Bank Account:</label>
                                    <select class="form-select" id="filter_bank_account_id">
                                        <option value="">All Accounts</option>
                                        @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}" {{ (string) $selectedAccountId === (string) $acc->id ? 'selected' : '' }}>
                                            {{ $acc->bank_name }} ({{ $acc->account_number }})
                                        </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1">Project / Site:</label>
                                    <select class="form-select" id="filter_project_id">
                                        <option value="">All Projects / Sites</option>
                                        <option value="none">Unassigned / General</option>
                                        @foreach(($projects ?? collect()) as $project)
                                        <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="form-label small fw-semibold text-muted mb-1">Transaction Type:</label>
                                    <select class="form-select" id="filter_type">
                                        <option value="">All Types</option>
                                        <option value="credit">Credit (+)</option>
                                        <option value="debit">Debit (-)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <button type="button" class="btn view-page-action" id="openAddTxModalBtn" title="Add Bank Transaction"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Bank Transaction</button>
                </div>
            </header>
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Bank Account</th>
                                <th>Project / Site</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                                <th>Date</th>
                                <th>Mode / Ref</th>
                                <th>Notes</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add Transaction Modal -->
<div class="modal fade" id="addTransactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form id="addTransactionForm" novalidate>
                @csrf
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark">Add Bank Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Bank Account*</label>
                            <select class="form-select" id="bank_account_id" name="bank_account_id" required>
                                <option value="">Choose bank account...</option>
                                @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">
                                    {{ $acc->bank_name }} ({{ $acc->account_number }}) — ₹ {{ number_format($acc->current_balance, 2) }}
                                </option>
                                @endforeach
                            </select>
                            <small class="text-danger error" id="bank_account_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Project / Site</label>
                            <select class="form-select" id="project_id" name="project_id">
                                <option value="">General / Unassigned Site</option>
                                @foreach(($projects ?? collect()) as $project)
                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error" id="project_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transaction Type*</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="credit">Credit (+) — Deposit / Payment In</option>
                                <option value="debit">Debit (-) — Withdrawal / Expense Out</option>
                            </select>
                            <small class="text-danger error" id="type_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Amount (₹)*</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" placeholder="0.00" required>
                            <small class="text-danger error" id="amount_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transaction Date*</label>
                            <input type="date" class="form-control" id="transaction_date" name="transaction_date" value="{{ date('Y-m-d') }}" required>
                            <small class="text-danger error" id="transaction_date_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Payment Mode</label>
                            <select class="form-select" id="payment_mode" name="payment_mode">
                                <option value="">Select mode...</option>
                                <option value="NEFT">NEFT</option>
                                <option value="RTGS">RTGS</option>
                                <option value="IMPS">IMPS</option>
                                <option value="UPI">UPI</option>
                                <option value="Cheque">Cheque</option>
                                <option value="Cash">Cash</option>
                            </select>
                            <small class="text-danger error" id="payment_mode_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Reference No. (UTR / Cheque)</label>
                            <input type="text" class="form-control" id="reference_no" name="reference_no" placeholder="Optional reference number">
                            <small class="text-danger error" id="reference_no_error"></small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold small">Notes / Remarks</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Optional details..."></textarea>
                            <small class="text-danger error" id="notes_error"></small>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-secondary btn-sm px-3" style="border-radius: 6px; font-weight: 600;" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm px-4" id="saveTxBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600;">Save Entry</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Are you sure?</h5>
                <p class="text-muted small mb-3">This entry will be removed and balance adjusted.</p>
                <input type="hidden" id="delete_tx_id">
                <div class="d-flex justify-content-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger btn-sm px-3" id="confirmDeleteTxBtn">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    let transactionsTable;

    $(document).ready(function() {
        transactionsTable = $('#transactionsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('ba.transactions.datatable') }}",
                data: function(d) {
                    d.bank_account_id = $('#filter_bank_account_id').val();
                    d.project_id = $('#filter_project_id').val();
                    d.type = $('#filter_type').val();
                }
            },
            dom: 'Bfrtip',
            initComplete: function () {
               const table = this.api();
               const search = $(table.table().container()).find('.dataTables_filter');
               const exports = table.buttons().container();
               exports.find('.buttons-excel').prepend('<i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>');
               exports.find('.buttons-pdf').prepend('<i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>');
               $('#viewPageActions .view-page-tools').prepend(search, exports);
            },
            buttons: [{
                    extend: 'excel',
                    text: 'Excel',
                    className: 'buttons-excel dt-button',
                    exportOptions: {
                        columns: [0, 1, 2, 3, 4, 5, 6, 7],
                        format: {
                            body: function(data, row, column, node) {
                                return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                            }
                        }
                    }
                },
                {
                    text: 'PDF',
                    className: 'buttons-pdf dt-button',
                    action: function(e, dt, node, config) {
                        let accountId = $('#filter_bank_account_id').val();
                        let projectId = $('#filter_project_id').val();
                        let type = $('#filter_type').val();
                        let params = new URLSearchParams();
                        if (accountId) params.append('bank_account_id', accountId);
                        if (projectId) params.append('project_id', projectId);
                        if (type) params.append('type', type);

                        let url = "{{ route('ba.transactions.export.pdf') }}";
                        let queryString = params.toString();
                        if (queryString) {
                            url += "?" + queryString;
                        }
                        window.location.href = url;
                    }
                }
            ],
            columns: [{
                    data: 'account_name',
                    name: 'bank_account_id'
                },
                {
                    data: 'project_name',
                    name: 'project_id'
                },
                {
                    data: 'type_badge',
                    name: 'type'
                },
                {
                    data: 'formatted_amount',
                    name: 'amount'
                },
                {
                    data: 'formatted_balance_after',
                    name: 'balance_after'
                },
                {
                    data: 'formatted_date',
                    name: 'transaction_date'
                },
                {
                    data: 'mode_ref',
                    name: 'payment_mode'
                },
                {
                    data: 'notes',
                    name: 'notes'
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

        // Custom JavaScript Toggle Handler for Edge Filter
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

        $('#filter_bank_account_id, #filter_project_id, #filter_type').on('change', function() {
            transactionsTable.ajax.reload();
        });

        $('#openAddTxModalBtn').on('click', function() {
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            $('#addTransactionForm')[0].reset();
            $('#transaction_date').val("{{ date('Y-m-d') }}");
            if ($('#filter_bank_account_id').val()) {
                $('#bank_account_id').val($('#filter_bank_account_id').val());
            }
            if ($('#filter_project_id').val() && $('#filter_project_id').val() !== 'none') {
                $('#project_id').val($('#filter_project_id').val());
            }
            $('#addTransactionModal').modal('show');
        });

        $('#addTransactionForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            let btn = $('#saveTxBtn');
            btn.prop('disabled', true).text('Saving...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ route('ba.transactions.store') }}",
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    btn.prop('disabled', false).text('Save Entry');
                    $('#nms-loader-overlay').removeClass('active');

                    if (response.status === 'success') {
                        $('#addTransactionModal').modal('hide');
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        transactionsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(form, response.message || 'Something went wrong.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Entry');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error saving transaction.');
                }
            });
        });

        $(document).on('click', '.deleteTxBtn', function() {
            $('#delete_tx_id').val($(this).data('id'));
            $('#deleteTxModal').modal('show');
        });

        $('#confirmDeleteTxBtn').on('click', function() {
            let txId = $('#delete_tx_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');
            $('#nms-loader-overlay').addClass('active');

            $.ajax({
                url: "{{ url('ba/transactions/delete') }}/" + txId,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    $('#deleteTxModal').modal('hide');

                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        transactionsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(document.getElementById('transactionsTable').closest('.card-soft'), response.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(document.getElementById('deleteTxModal'), xhr, 'Error deleting transaction.');
                }
            });
        });
    });
</script>
@endsection