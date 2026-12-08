@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-tools text-primary me-1" aria-hidden="true"></i>Assets / Machinery</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <x-am.table-filter label="Filter Assets">
                            <label class="form-label small fw-semibold text-muted mb-1" for="filter_condition_status">Filter by Condition</label>
                            <select class="form-select mb-2" id="filter_condition_status">
                                <option value="">All Conditions</option>
                                @foreach($conditionLabels as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="filter_status">Filter by Status</label>
                            <select class="form-select" id="filter_status">
                                <option value="">All Statuses</option>
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </x-am.table-filter>
                    </div>
                    <button type="button" title="Add Asset" class="btn view-page-action" data-bs-toggle="modal" data-bs-target="#addAssetModal"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Asset</button>
                </div>
            </header>
            <div class="card-soft datatable-card shadow-sm position-relative">

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="assetsTable">
                        <thead>
                            <tr>
                                <th>Asset / Machine</th>
                                <th>Stock (Total / Available)</th>
                                <th class="text-end">Purchase Cost</th>
                                <th class="text-center">Condition</th>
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

<!-- 1. Add Asset Modal -->
<div class="modal fade" id="addAssetModal" tabindex="-1" aria-labelledby="addAssetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="addAssetForm" novalidate>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="addAssetModalTitle">
                        <i class="bi bi-tools me-1 text-primary"></i> Add Asset / Machine
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="asset_name" id="add_asset_name" maxlength="150" placeholder=" " required>
                                <label class="form-label-joint">Asset / Machine Name*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="asset_code" id="add_asset_code" maxlength="60" placeholder=" ">
                                <label class="form-label-joint">Asset Code / Tag (e.g. GRN-01)</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="category" id="add_category" maxlength="80" placeholder=" ">
                                <label class="form-label-joint">Category (e.g. Grinder, Drill)</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" min="0" max="100000" step="1" class="form-control" name="total_qty" id="add_total_qty" value="1" placeholder=" " required>
                                <label class="form-label-joint">Initial Quantity*</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="purchase_cost" id="add_purchase_cost" placeholder=" ">
                                <label class="form-label-joint">Purchase Cost (&#8377;)</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="condition_status" id="add_condition_status" required>
                                    @foreach($conditionLabels ?? [] as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint">Condition*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="status" id="add_status" required>
                                    <option value="1" selected>Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <label class="form-label-joint">Status*</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="input-floating-wrap">
                                <textarea class="form-control" name="notes" id="add_notes" maxlength="1000" rows="2" placeholder=" "></textarea>
                                <label class="form-label-joint">Notes / Remarks</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveAssetBtn">Save Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Edit Asset Modal -->
<div class="modal fade" id="editAssetModal" tabindex="-1" aria-labelledby="editAssetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="editAssetForm" novalidate>
                @csrf
                @method('PUT')
                <input type="hidden" id="edit_asset_id">
                <div class="modal-header">
                    <h5 class="modal-title" id="editAssetModalTitle">
                        <i class="bi bi-pencil-square me-1 text-primary"></i> Edit Asset / Machine
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="asset_name" id="edit_asset_name" maxlength="150" placeholder=" " required>
                                <label class="form-label-joint">Asset / Machine Name*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="asset_code" id="edit_asset_code" maxlength="60" placeholder=" ">
                                <label class="form-label-joint">Asset Code / Tag</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="category" id="edit_category" maxlength="80" placeholder=" ">
                                <label class="form-label-joint">Category</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" min="0" max="100000" step="1" class="form-control" name="total_qty" id="edit_total_qty" placeholder=" " required>
                                <label class="form-label-joint">Total Quantity*</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="purchase_cost" id="edit_purchase_cost" placeholder=" ">
                                <label class="form-label-joint">Purchase Cost (&#8377;)</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="condition_status" id="edit_condition_status" required>
                                    @foreach($conditionLabels ?? [] as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint">Condition*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="status" id="edit_status" required>
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                                <label class="form-label-joint">Status*</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="input-floating-wrap">
                                <textarea class="form-control" name="notes" id="edit_notes" maxlength="1000" rows="2" placeholder=" "></textarea>
                                <label class="form-label-joint">Notes / Remarks</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="updateAssetBtn">Update Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Add Stock Modal -->
<div class="modal fade" id="addStockModal" tabindex="-1" aria-labelledby="addStockModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <form id="addStockForm" novalidate>
                @csrf
                <input type="hidden" id="stock_asset_id">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="addStockModalTitle">Add Stock Units</h5>
                        <p class="text-muted small mb-0" id="stockAssetName">Asset</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Quantity to Add*</label>
                        <input type="number" min="1" max="100000" step="1" class="form-control" name="add_qty" id="add_stock_qty" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Notes</label>
                        <input type="text" class="form-control" name="notes" id="add_stock_notes" maxlength="255" placeholder="Optional purchase/stock note">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="confirmAddStockBtn">Add Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. Delete Asset Modal -->
<div class="modal fade" id="deleteAssetModal" tabindex="-1" aria-labelledby="deleteAssetModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteAssetModalTitle"><i class="bi bi-exclamation-circle text-danger me-2" aria-hidden="true"></i>Are you sure?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mb-0">This asset will be deleted permanently.</p>
                <input type="hidden" id="delete_asset_id">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirmDeleteAssetBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>

<!-- Floating Add Button -->
@endsection

@section('scripts')
<script>
    let assetsTable;

    $(document).ready(function() {
        assetsTable = $('#assetsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('am.assets.datatable') }}",
                data: function(d) {
                    d.condition_status = $('#filter_condition_status').val();
                    d.status = $('#filter_status').val();
                }
            },
            dom: '<"d-flex flex-wrap justify-content-between align-items-start column-gap-3 pe-3"Bf>rtip',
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
                    columns: [0, 1, 2, 3],
                    format: {
                        body: function(data) {
                            return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }, {
                text: 'PDF',
                className: 'buttons-pdf dt-button',
                action: function() {
                    window.location.href = "{{ route('am.assets.export.pdf') }}";
                }
            }],
            columns: [{
                    data: 'asset_info',
                    name: 'asset_name'
                },
                {
                    data: 'stock_col',
                    name: 'total_qty'
                },
                {
                    data: 'cost_col',
                    name: 'purchase_cost',
                    className: 'text-end'
                },
                {
                    data: 'condition_badge',
                    name: 'condition_status',
                    className: 'text-center'
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                },
                {
                    data: 'action',
                    name: 'action',
                    className: 'text-center',
                    orderable: false,
                    searchable: false
                }
            ]
        });

        $('#filter_condition_status, #filter_status').on('change', function() {
            assetsTable.ajax.reload();
        });

        $('#addAssetForm').on('submit', function(e) {
            e.preventDefault();
            if (!formValidation.validate(this)) return;
            const btn = $('#saveAssetBtn');
            btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "{{ route('am.assets.store') }}",
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Save Asset');
                    $('#addAssetModal').modal('hide');
                    $('#addAssetForm')[0].reset();
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assetsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Asset');
                    formValidation.requestError(document.getElementById('addAssetForm'), xhr, 'Error saving asset.');
                }
            });
        });

        $(document).on('click', '.editAssetBtn', function() {
            const d = $(this).data();
            $('#edit_asset_id').val(d.id);
            $('#edit_asset_name').val(d.asset_name);
            $('#edit_asset_code').val(d.asset_code);
            $('#edit_category').val(d.category);
            $('#edit_total_qty').val(d.total_qty).attr('min', Math.max(0, d.total_qty - d.available_qty));
            $('#edit_purchase_cost').val(d.purchase_cost);
            $('#edit_condition_status').val(d.condition_status);
            $('#edit_status').val(d.status);
            $('#edit_notes').val(d.notes);
            $('#editAssetModal').modal('show');
        });

        $('#editAssetForm').on('submit', function(e) {
            e.preventDefault();
            if (!formValidation.validate(this)) return;
            const id = $('#edit_asset_id').val();
            const btn = $('#updateAssetBtn');
            btn.prop('disabled', true).text('Updating...');

            $.ajax({
                url: "{{ url('am/assets/update') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Update Asset');
                    $('#editAssetModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assetsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Update Asset');
                    formValidation.requestError(document.getElementById('editAssetForm'), xhr, 'Error updating asset.');
                }
            });
        });

        $(document).on('click', '.addStockBtn', function() {
            $('#stock_asset_id').val($(this).data('id'));
            $('#stockAssetName').text($(this).data('name'));
            $('#add_stock_qty').val(1);
            $('#add_stock_notes').val('');
            $('#addStockModal').modal('show');
        });

        $('#addStockForm').on('submit', function(e) {
            e.preventDefault();
            if (!formValidation.validate(this)) return;
            const id = $('#stock_asset_id').val();
            const btn = $('#confirmAddStockBtn');
            btn.prop('disabled', true).text('Adding...');

            $.ajax({
                url: "{{ url('am/assets/add-stock') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Add Stock');
                    $('#addStockModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assetsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Add Stock');
                    formValidation.requestError(document.getElementById('addStockForm'), xhr, 'Error adding stock.');
                }
            });
        });

        $(document).on('change', '.status-toggle', function() {
            const toggle = this;
            const scope = document.getElementById('assetsTable').closest('.card-soft');
            const id = $(this).data('id');
            const status = $(this).is(':checked') ? 1 : 0;
            formValidation.clear(scope);
            toggle.disabled = true;
            $.ajax({
                url: "{{ route('am.assets.update-status') }}",
                type: 'POST',
                data: {
                    id: id,
                    status: status,
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                },
                error: function(xhr) {
                    toggle.checked = !status;
                    formValidation.requestError(scope, xhr, 'Error updating asset status.');
                },
                complete: function() {
                    toggle.disabled = false;
                }
            });
        });

        $(document).on('click', '.deleteAssetBtn', function() {
            $('#delete_asset_id').val($(this).data('id'));
            $('#deleteAssetModal').modal('show');
        });

        $('#confirmDeleteAssetBtn').on('click', function() {
            const modal = document.getElementById('deleteAssetModal');
            formValidation.clear(modal);
            const id = $('#delete_asset_id').val();
            const btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('am/assets/delete') }}/" + id,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (res.status === 'success') {
                        $('#deleteAssetModal').modal('hide');
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        assetsTable.ajax.reload(null, false);
                    } else {
                        formValidation.formError(modal, res.message || 'Error deleting asset.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    formValidation.requestError(modal, xhr, 'Error deleting asset.');
                }
            });
        });
    });
</script>
@endsection
