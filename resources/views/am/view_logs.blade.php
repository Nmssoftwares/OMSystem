@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="card-soft p-3 bg-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius: 12px;">
                <div class="d-flex align-items-center gap-2">
                    <select class="form-select form-select-sm" id="filter_action_type" style="min-width: 190px;">
                        <option value="">All Actions</option>
                        <option value="stock_in">Stock In</option>
                        <option value="issue">Issue</option>
                        <option value="return">Return</option>
                        <option value="damage">Damage</option>
                        <option value="loss">Loss</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
                <a href="{{ route('am.logs.export.pdf') }}" class="btn btn-sm btn-outline-danger px-3" style="border-radius: 6px; font-weight: 600;">
                    <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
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
        const logsTable = $('#logsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('am.logs.datatable') }}",
                data: function(d) {
                    d.action_type = $('#filter_action_type').val();
                }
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

        $('#filter_action_type').on('change', function() {
            logsTable.ajax.reload();
        });
    });
</script>
@endsection