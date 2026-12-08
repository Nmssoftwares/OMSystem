@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-clock-history text-primary me-1" aria-hidden="true"></i>Asset Audit Logs</h1>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="view-page-tools" data-am-table-toolbar>
                        <x-am.table-filter id="am-logs-filter" label="Filter Audit Logs">
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-logs-action-filter">Filter by Action</label>
                            <select class="form-select" id="am-logs-action-filter">
                                <option value="">All Actions</option>
                                <option value="stock_in">Stock In</option>
                                <option value="issue">Issue</option>
                                <option value="return">Return</option>
                                <option value="damage">Damage</option>
                                <option value="loss">Loss</option>
                                <option value="transfer">Transfer</option>
                            </select>
                        </x-am.table-filter>
                    </div>
                </div>
            </header>
            <div class="card-soft datatable-card shadow-sm position-relative">

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="am-logs-table">
                        <thead>
                            <tr>
                                <th>Asset / Machine</th>
                                <th class="text-center">Action</th>
                                <th class="text-center">Quantity</th>
                                <th>Worker / Mason</th>
                                <th>Project / Site</th>
                                <th>By</th>
                                <th>Date &amp; Time</th>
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
    $(document).ready(function() {
        const excelCellDecoder = document.createElement('textarea');
        const auditLogsTable = $('#am-logs-table').DataTable({
            processing: true,
            serverSide: true,
            lengthChange: false,
            ajax: {
                url: "{{ route('am.logs.datatable') }}",
                data: function(requestData) {
                    requestData.action_type = $('#am-logs-action-filter').val();
                }
            },
            dom: '<"d-none"f>rtip',
            initComplete: function() {
                mountAmTableControls(this.api(), {
                    excelColumns: [0, 1, 2, 3, 4, 5, 6],
                    pdfUrl: @js(route('am.logs.export.pdf')),
                    formatExcelCell: function(cellValue) {
                        excelCellDecoder.innerHTML = String(cellValue ?? '').replace(/<[^>]*>/g, ' ');
                        return excelCellDecoder.value.replace(/\s+/g, ' ').trim();
                    }
                });
            },
            columns: [{
                    data: 'asset_col',
                    name: 'asset_id'
                },
                {
                    data: 'action_badge',
                    name: 'action_type',
                    className: 'text-center'
                },
                {
                    data: 'qty_col',
                    name: 'qty',
                    className: 'text-center'
                },
                {
                    data: 'holder_col',
                    name: 'user_id'
                },
                {
                    data: 'project_col',
                    name: 'project_id'
                },
                {
                    data: 'performed_by_col',
                    name: 'performed_by'
                },
                {
                    data: 'date_col',
                    name: 'created_at'
                }
            ]
        });

        $('#am-logs-action-filter').on('change', function() {
            auditLogsTable.ajax.reload();
        });
    });
</script>
@endsection
