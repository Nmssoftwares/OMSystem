@extends('shared.layouts.app')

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

    #historyTransactionsTable_wrapper .dt-buttons,
    #historyTransactionsTable_wrapper .dataTables_filter {
        display: none !important;
    }

    [data-theme="dark"] .pc-slim-bar {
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
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h1 class="view-page-title mb-0">
                        <i class="bi bi-clock-history text-primary me-1" aria-hidden="true"></i>Settled Petty Cash History
                    </h1>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                            <div class="view-page-search">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <input type="text" class="form-control" id="customHistorySearch" placeholder="Search history..." aria-label="Search history">
                            </div>
                            <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export history">
                                <button type="button" class="btn" id="customHistoryExcelBtn" title="Download Excel">
                                    <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">Excel</span>
                                </button>
                                <button type="button" class="btn" id="customHistoryPdfBtn" title="Download PDF">
                                    <i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>
                                    <span class="d-none d-sm-inline">PDF</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </header>
            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="historyTransactionsTable">
                        <thead>
                            <tr>
                                <th>Worker Name</th>
                                <th>Amount</th>
                                <th>Type</th>
                                <th>Paid From</th>
                                <th>Date</th>
                                <th>Given By</th>
                                <th>Notes / Remarks</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    let historyTable;

    $(document).ready(function() {
        historyTable = $('#historyTransactionsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('pc.transactions.history.datatable') }}",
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
                    window.location.href = "{{ route('pc.transactions.history.export.pdf') }}";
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
                }
            ]
        });

        let searchTimer;
        $('#customHistorySearch').on('keyup input', function() {
            const searchTerm = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function() {
                historyTable.search(searchTerm).draw();
            }, 250);
        });

        $('#customHistoryExcelBtn').on('click', function() {
            historyTable.button('.buttons-excel').trigger();
        });

        $('#customHistoryPdfBtn').on('click', function() {
            window.location.href = "{{ route('pc.transactions.history.export.pdf') }}";
        });
    });
</script>
@endsection