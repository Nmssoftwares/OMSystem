@extends('shared.layouts.app')

@section('content')
<style>
    #am-logs-table_wrapper .dt-buttons,
    #am-logs-table_wrapper .dataTables_filter {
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
                <h1 class="view-page-title mb-0"><i class="bi bi-clock-history text-primary me-1" aria-hidden="true"></i>Asset Audit Logs</h1>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="view-page-tools" data-am-table-toolbar>
                        <x-am.table-filter id="am-logs-filter" label="Filter Audit Logs">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                <span class="small fw-bold text-dark">Filter Audit Logs</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="am-logs-reset-filters" style="font-size: 0.75rem;">
                                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                                </button>
                            </div>
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-logs-action-filter">Filter by Action</label>
                            <select class="form-select form-select-sm" id="am-logs-action-filter" data-am-report-filter="action_type">
                                <option value="">All Actions</option>
                                @foreach(\App\Models\AmAssetLog::ACTION_LABELS as $action => $label)
                                <option value="{{ $action }}">{{ $label }}</option>
                                @endforeach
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
        const filterSelectors = ['#am-logs-action-filter'];

        function syncLogsFilterIndicator() {
            let activeCount = 0;

            filterSelectors.forEach(function(selector) {
                const $el = $(selector);
                const val = $el.val();
                if (val !== null && String(val).trim() !== '') {
                    activeCount++;
                    $el.addClass('border-primary');
                } else {
                    $el.removeClass('border-primary');
                }
            });

            const $wrap = $('#am-logs-filter').closest('.card-edge-filter-wrap');
            const $btn = $wrap.find('.card-edge-filter-btn').first();
            if (!$btn.length) return;

            let $badge = $btn.find('.filter-active-badge');
            if (!$badge.length) {
                $badge = $('<span class="filter-active-badge" id="logsFilterActiveCount">0</span>');
                $btn.append($badge);
            }

            const $resetBtn = $('#am-logs-reset-filters');

            if (activeCount > 0) {
                $btn.addClass('has-active-filters').attr('title', `Filter Audit Logs (${activeCount} active)`);
                $badge.text(activeCount);
                $resetBtn.removeClass('d-none');
            } else {
                $btn.removeClass('has-active-filters').attr('title', 'Filter Audit Logs');
                $badge.text('0');
                $resetBtn.addClass('d-none');
            }
        }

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

        $('#am-logs-filter').on('click', function(e) {
            e.stopPropagation();
        });

        $('#am-logs-action-filter').on('change', function() {
            syncLogsFilterIndicator();
            auditLogsTable.ajax.reload();
        });

        $('#am-logs-reset-filters').on('click', function(e) {
            e.stopPropagation();
            $('#am-logs-action-filter').val('');
            syncLogsFilterIndicator();
            auditLogsTable.ajax.reload();
        });

        syncLogsFilterIndicator();
    });
</script>
@endsection