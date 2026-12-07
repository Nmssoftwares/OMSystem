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
    #transactionsTable_wrapper .dt-buttons,
    #transactionsTable_wrapper .dataTables_filter {
        display: none !important;
    }
    .pc-list-card {
        overflow: hidden;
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
    .pc-modal .modal-body {
        padding: 8px 16px !important;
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
    [data-theme="dark"] .pc-list-card .dataTables_filter input {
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
    [data-theme="dark"] .pc-modal .text-dark {
        color: #cbd5e1 !important;
    }
    [data-theme="dark"] .pc-modal .text-muted {
        color: #a6b4c6 !important;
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
                        <i class="bi bi-wallet2 text-primary me-1"></i>Petty Cash Entries
                    </h1>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customTransactionSearch" placeholder="Search entries..." aria-label="Search entries">
                            </div>
                            <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export transactions">
                                <button type="button" class="btn" id="customTransactionExcelBtn" title="Download Excel">
                                    <i class="bi bi-file-earmark-excel text-success"></i>
                                    <span class="d-none d-sm-inline">Excel</span>
                                </button>
                                <button type="button" class="btn" id="customTransactionPdfBtn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                    <span class="d-none d-sm-inline">PDF</span>
                                </button>
                            </div>
                        </div>
                        <a href="{{ route('pc.transactions.create') }}" title="Add New Entry" class="btn view-page-action"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add New Entry</a>
                    </div>
                </div>
            </header>
            <div class="pc-list-card position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="transactionsTable">
                        <thead>
                            <tr>
                                <th>Worker Name</th>
                                <th>Amount</th>
                                <th>Type</th>
                                <th>Paid From</th>
                                <th>Date</th>
                                <th>Given By</th>
                                <th>Notes / Remarks</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Floating Add Button -->

<!-- Delete Modal -->
<div class="modal fade" id="deleteTxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg pc-modal">
            <div class="modal-body text-center p-4">
                <div class="text-danger mb-3">
                    <i class="bi bi-exclamation-circle fs-1"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1">Are you sure?</h5>
                <p class="text-muted small mb-3">This cash entry will be deleted permanently.</p>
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
    let txTable;

    $(document).ready(function() {
        txTable = $('#transactionsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('pc.transactions.datatable') }}",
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
            }, {
                text: 'PDF',
                className: 'buttons-pdf dt-button',
                action: function(e, dt, node, config) {
                    window.location.href = "{{ route('pc.transactions.export.pdf') }}";
                }
            }],
            columns: [{
                    data: 'worker_name',
                    name: 'user_id'
                },
                {
                    data: 'formatted_amount',
                    name: 'amount'
                },
                {
                    data: 'type_badge',
                    name: 'transaction_type'
                },
                {
                    data: 'paid_from',
                    name: 'payment_mode'
                },
                {
                    data: 'formatted_date',
                    name: 'transaction_date'
                },
                {
                    data: 'given_by_admin',
                    name: 'given_by'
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

        let searchTimer;
        $('#customTransactionSearch').on('keyup input', function() {
            const searchTerm = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                txTable.search(searchTerm).draw();
            }, 250);
        });

        $('#customTransactionExcelBtn').on('click', function() {
            txTable.button('.buttons-excel').trigger();
        });

        $('#customTransactionPdfBtn').on('click', function() {
            window.location.href = "{{ route('pc.transactions.export.pdf') }}";
        });

        $(document).on('click', '.deleteTxBtn', function() {
            $('#delete_tx_id').val($(this).data('id'));
            $('#deleteTxModal').modal('show');
        });

        $('#confirmDeleteTxBtn').on('click', function() {
            let id = $('#delete_tx_id').val();
            let btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('pc/transactions/delete') }}/" + id,
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    $('#deleteTxModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    txTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    formValidation.requestError(document.getElementById('deleteTxModal'), xhr, 'Error deleting entry.');
                }
            });
        });
    });
</script>
@endsection