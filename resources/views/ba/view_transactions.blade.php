@extends('ba.layouts.app')

@section('content')
<style>
    /* Hide default DataTables top controls so Excel/PDF never flash above table on refresh */
    #transactionsTable_wrapper .dt-buttons,
    #transactionsTable_wrapper .dataTables_filter {
        display: none !important;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-arrow-left-right text-primary me-1" aria-hidden="true"></i>Bank Transactions / Ledger</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="card-edge-filter-wrap">
                            <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Transactions">
                                <i class="bi bi-funnel-fill fs-5"></i>
                            </button>
                            <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                                <div class="mb-2">
                                    <label for="filter_bank_account_id" class="form-label small fw-semibold text-muted mb-1">Bank Account</label>
                                    <select class="form-select form-select-sm" id="filter_bank_account_id">
                                        <option value="">All Accounts</option>
                                        @foreach($accounts as $acc)
                                        <option value="{{ $acc->id }}">{{ $acc->bank_name }} ({{ $acc->account_number }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label for="filter_project_id" class="form-label small fw-semibold text-muted mb-1">Project</label>
                                    <select class="form-select form-select-sm" id="filter_project_id">
                                        <option value="">All Projects</option>
                                        @foreach($projects as $proj)
                                        @php
                                        $projectLabel = $proj->project_name ?? $proj->title ?? $proj->name ?? ('Project #' . $proj->id);
                                        @endphp
                                        <option value="{{ $proj->id }}">{{ $projectLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="filter_type" class="form-label small fw-semibold text-muted mb-1">Type</label>
                                    <select class="form-select form-select-sm" id="filter_type">
                                        <option value="">All Types</option>
                                        <option value="{{ \App\Models\BaTransaction::TYPE_CREDIT }}">Credit (+)</option>
                                        <option value="{{ \App\Models\BaTransaction::TYPE_DEBIT }}">Debit (-)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search transactions..." aria-label="Search transactions">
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
                    <button type="button" class="btn view-page-action" id="openAddTransactionModalBtn" title="Record Transaction"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Record Transaction</button>
                </div>
            </header>

            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bank Account</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                                <th>Project</th>
                                <th>Details</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Record Transaction Modal -->
<div class="modal fade" id="addTransactionModal" tabindex="-1" aria-labelledby="addTransactionModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <form id="addTransactionForm" novalidate>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addTransactionModalTitle">Record Bank Transaction</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Bank Account*</label>
                            <select class="form-select" id="tx_bank_account_id" name="bank_account_id" required>
                                <option value="">Select Account...</option>
                                @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->bank_name }} - {{ $acc->account_number }} (₹ {{ number_format((float) $acc->current_balance, 2) }})</option>
                                @endforeach
                            </select>
                            <small class="text-danger error" id="bank_account_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transaction Type*</label>
                            <select class="form-select" id="tx_type" name="type" required>
                                <option value="{{ \App\Models\BaTransaction::TYPE_CREDIT }}">Credit (+)</option>
                                <option value="{{ \App\Models\BaTransaction::TYPE_DEBIT }}">Debit (-)</option>
                            </select>
                            <small class="text-danger error" id="type_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Amount (₹)*</label>
                            <input type="number" step="0.01" min="0.01" class="form-control" id="tx_amount" name="amount" required>
                            <small class="text-danger error" id="amount_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Transaction Date*</label>
                            <input type="date" class="form-control" id="tx_transaction_date" name="transaction_date" value="{{ now()->toDateString() }}" required>
                            <small class="text-danger error" id="transaction_date_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Payment Mode</label>
                            <select class="form-select" id="tx_payment_mode" name="payment_mode">
                                <option value="">Select Mode...</option>
                                @foreach(($paymentModes ?? \App\Models\BaTransaction::PAYMENT_MODES) as $modeKey => $modeLabel)
                                <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error" id="payment_mode_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold small">Project</label>
                            <select class="form-select" id="tx_project_id" name="project_id">
                                <option value="">Optional Project...</option>
                                @foreach($projects as $proj)
                                @php
                                $projectLabel = $proj->project_name ?? $proj->title ?? $proj->name ?? ('Project #' . $proj->id);
                                @endphp
                                <option value="{{ $proj->id }}">{{ $projectLabel }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error" id="project_id_error"></small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold small">Reference No</label>
                            <input type="text" class="form-control" id="tx_reference_no" name="reference_no" placeholder="UTR / Cheque / Receipt no">
                            <small class="text-danger error" id="reference_no_error"></small>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold small">Notes / Remarks</label>
                            <textarea class="form-control" id="tx_notes" name="notes" rows="2" placeholder="Optional notes..."></textarea>
                            <small class="text-danger error" id="notes_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveTransactionBtn">Save Transaction</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteTransactionModal" tabindex="-1" aria-labelledby="deleteTransactionModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteTransactionModalTitle"><i class="bi bi-exclamation-circle text-danger me-2" aria-hidden="true"></i>Are you sure?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0">This transaction will be deleted and account balance will be adjusted.</p>
                <input type="hidden" id="delete_transaction_id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteTransactionBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let transactionsTable;

    $(document).ready(function() {
        function buildPdfExportUrl() {
            const params = new URLSearchParams({
                bank_account_id: $('#filter_bank_account_id').val() || '',
                project_id: $('#filter_project_id').val() || '',
                type: $('#filter_type').val() || ''
            });
            return "{{ route('ba.transactions.export.pdf') }}?" + params.toString();
        }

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
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6],
                    format: {
                        body: function(data, row, column, node) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'date_formatted',
                    name: 'transaction_date'
                },
                {
                    data: 'account_info',
                    name: 'bank_account_id'
                },
                {
                    data: 'type_badge',
                    name: 'type'
                },
                {
                    data: 'amount_formatted',
                    name: 'amount'
                },
                {
                    data: 'balance_after_formatted',
                    name: 'balance_after'
                },
                {
                    data: 'project_info',
                    name: 'project_id'
                },
                {
                    data: 'details_info',
                    name: 'notes',
                    orderable: false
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
                transactionsTable.search(val).draw();
            }, 250);
        });

        $('#customExcelBtn').on('click', function() {
            transactionsTable.button('.buttons-excel').trigger();
        });

        $('#customPdfBtn').on('click', function() {
            window.location.href = buildPdfExportUrl();
        });

        // Edge Filter Dropdown Toggle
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

        $('#openAddTransactionModalBtn').on('click', function() {
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            $('#addTransactionForm')[0].reset();
            $('#tx_transaction_date').val("{{ now()->toDateString() }}");
            $('#tx_type').val("{{ \App\Models\BaTransaction::TYPE_CREDIT }}");
            $('#addTransactionModal').modal('show');
        });

        $('#addTransactionForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;

            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            let btn = $('#saveTransactionBtn');
            btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "{{ route('ba.transactions.store') }}",
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    bank_account_id: $('#tx_bank_account_id').val(),
                    type: $('#tx_type').val(),
                    amount: $('#tx_amount').val(),
                    transaction_date: $('#tx_transaction_date').val(),
                    payment_mode: $('#tx_payment_mode').val(),
                    project_id: $('#tx_project_id').val(),
                    reference_no: $('#tx_reference_no').val(),
                    notes: $('#tx_notes').val()
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Save Transaction');
                    if (response.status === 'success') {
                        $('#addTransactionModal').modal('hide');
                        if (typeof showAlert === 'function') showAlert('success', response.message);
                        transactionsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(form, response.message || 'Failed to record transaction.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Transaction');
                    formValidation.requestError(form, xhr, 'Error recording transaction.');
                }
            });
        });

        $(document).on('click', '.deleteTransactionBtn', function() {
            $('#delete_transaction_id').val($(this).data('id'));
            $('#deleteTransactionModal').modal('show');
        });

        $('#confirmDeleteTransactionBtn').on('click', function() {
            let id = $('#delete_transaction_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ route('ba.transactions.destroy', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#deleteTransactionModal').modal('hide');
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', response.message);
                        transactionsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(document.getElementById('transactionsTable').closest('.card-soft'), response.message);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    formValidation.requestError(document.getElementById('deleteTransactionModal'), xhr, 'Error deleting transaction.');
                }
            });
        });
    });
</script>
@endsection