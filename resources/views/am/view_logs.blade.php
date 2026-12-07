@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <x-am.table-filter label="Filter Audit Logs">
                    <label class="form-label small fw-semibold text-muted mb-1" for="filter_action_type">Filter by Action</label>
                    <select class="form-select form-select-sm" id="filter_action_type">
                        <option value="">All Actions</option>
                        <option value="stock_in">Stock In</option>
                        <option value="issue">Issue</option>
                        <option value="return">Return</option>
                        <option value="damage">Damage</option>
                        <option value="loss">Loss</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </x-am.table-filter>

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="logsTable">
                        <thead>
                            <tr>
                                <th>Asset / Machine</th>
                                <th class="text-center">Action</th>
                                <th class="text-center">Qty</th>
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
        const excelCell = document.createElement('textarea');
        const logsTable = $('#logsTable').DataTable({
            processing: true,
            serverSide: true,
            lengthChange: false,
            ajax: {
                url: "{{ route('am.logs.datatable') }}",
                data: function(d) {
                    d.action_type = $('#filter_action_type').val();
                }
            },
            dom: '<"d-flex flex-wrap justify-content-between align-items-start column-gap-3 pe-3"Bf>rtip',
            buttons: [{
                extend: 'excel',
                text: 'Excel',
                className: 'buttons-excel dt-button',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5, 6],
                    format: {
                        body: function(data) {
                            excelCell.innerHTML = String(data ?? '').replace(/<[^>]*>/g, ' ');
                            return excelCell.value.replace(/\s+/g, ' ').trim();
                        }
                    }
                }
            }, {
                text: 'PDF',
                className: 'buttons-pdf dt-button',
                action: function() {
                    window.location.href = "{{ route('am.logs.export.pdf') }}";
                }
            }],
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

        $('#filter_action_type').on('change', function() {
            logsTable.ajax.reload();
        });
    });
</script>
@endsection
