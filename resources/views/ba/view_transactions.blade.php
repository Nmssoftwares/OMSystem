@extends('shared.layouts.app')

@section('content')
<style>
    /* Hide default DataTables top controls so Excel/PDF never flash above table on refresh */
    #transactionsTable_wrapper .dt-buttons,
    #transactionsTable_wrapper .dataTables_filter {
        display: none !important;
    }

    .card-edge-filter-btn {
        position: relative;
    }

    .card-edge-filter-btn.has-active-filters {
        background-color: #334e68 !important;
        color: #ffffff !important;
        border-color: #334e68 !important;
    }

    .card-edge-filter-btn .filter-active-badge {
        position: absolute;
        top: -5px;
        right: -5px;
        min-width: 17px;
        height: 17px;
        padding: 0 4px;
        border-radius: 999px;
        background-color: #dc2626;
        color: #ffffff;
        font-size: 0.65rem;
        font-weight: 700;
        line-height: 17px;
        text-align: center;
        display: none;
        box-shadow: 0 0 0 2px #ffffff;
    }

    .card-edge-filter-btn.has-active-filters .filter-active-badge {
        display: inline-block;
    }

    [data-theme="dark"] .card-edge-filter-btn .filter-active-badge {
        box-shadow: 0 0 0 2px #1e293b;
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-arrow-left-right text-primary me-1" aria-hidden="true"></i>Bank Transactions / Ledger</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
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
                        <div class="card-edge-filter-wrap">
                            <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Transactions" aria-label="Filter Transactions">
                                <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                                <span class="filter-active-badge" id="filterActiveCount">0</span>
                            </button>
                            <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                    <span class="small fw-bold text-dark">Filter Ledger</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="resetFiltersBtn" style="font-size: 0.75rem;">
                                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                                    </button>
                                </div>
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
                    </div>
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
    let transactionsTable;

    function updateActiveFilterState() {
        let activeCount = 0;
        const filters = ['#filter_bank_account_id', '#filter_project_id', '#filter_type'];

        filters.forEach(function(selector) {
            const val = $(selector).val();
            if (val !== null && String(val).trim() !== '') {
                activeCount++;
                $(selector).addClass('border-primary');
            } else {
                $(selector).removeClass('border-primary');
            }
        });

        const $btn = $('#customFilterToggleBtn');
        const $badge = $('#filterActiveCount');
        const $resetBtn = $('#resetFiltersBtn');

        if (activeCount > 0) {
            $btn.addClass('has-active-filters').attr('title', `Filter Transactions (${activeCount} active)`);
            $badge.text(activeCount);
            $resetBtn.removeClass('d-none');
        } else {
            $btn.removeClass('has-active-filters').attr('title', 'Filter Transactions');
            $badge.text('0');
            $resetBtn.addClass('d-none');
        }
    }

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
            order: [
                [0, 'desc']
            ],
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
                    name: 'transaction_date',
                    orderData: [0, 7]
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
                    data: 'id',
                    name: 'id',
                    visible: false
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
            updateActiveFilterState();
            transactionsTable.ajax.reload();
        });

        $('#resetFiltersBtn').on('click', function(e) {
            e.stopPropagation();
            $('#filter_bank_account_id, #filter_project_id, #filter_type').val('');
            updateActiveFilterState();
            transactionsTable.ajax.reload();
        });

        updateActiveFilterState();
    });
</script>
@endsection