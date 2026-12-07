@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-box-arrow-up-right text-primary me-1" aria-hidden="true"></i>Asset Assignments</h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <x-am.table-filter label="Filter Assignments">
                            <label class="form-label small fw-semibold text-muted mb-1" for="filter_user_id">Filter by Worker / Mason</label>
                            <select class="form-select mb-2" id="filter_user_id">
                                <option value="">All Workers / Masons</option>
                                @foreach($workers ?? [] as $w)
                                <option value="{{ $w->id }}">{{ trim(($w->first_name ?? '') . ' ' . ($w->last_name ?? '')) }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="filter_project_id">Filter by Project / Site</label>
                            <select class="form-select mb-2" id="filter_project_id">
                                <option value="">All Sites / Projects</option>
                                <option value="none">General (No Site)</option>
                                @foreach($projects ?? [] as $p)
                                <option value="{{ $p->id }}">{{ $p->project_name }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="filter_status">Filter by Status</label>
                            <select class="form-select" id="filter_status">
                                <option value="">All Statuses</option>
                                @foreach($statusMeta ?? [] as $k => $m)
                                <option value="{{ $k }}">{{ $m['label'] }}</option>
                                @endforeach
                            </select>
                        </x-am.table-filter>
                    </div>
                    <button type="button" title="Issue Asset" aria-label="Issue Asset" class="btn view-page-action" data-bs-toggle="modal" data-bs-target="#issueAssetModal"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Issue Asset</button>
                </div>
            </header>
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">

                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="assignmentsTable">
                        <thead>
                            <tr>
                                <th>Asset / Machine</th>
                                <th>Worker / Mason</th>
                                <th>Project / Site</th>
                                <th>Quantity</th>
                                <th>Dates</th>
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

<!-- 1. Issue Asset Modal -->
<div class="modal fade" id="issueAssetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form id="issueAssetForm" novalidate>
                @csrf
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold text-dark fs-6">
                        <i class="bi bi-box-arrow-right me-1 text-primary"></i> Issue Asset to Worker / Site
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Asset / Machine*</label>
                            <select class="form-select" name="asset_id" required>
                                <option value="">Choose asset...</option>
                                @foreach($assets ?? [] as $a)
                                <option value="{{ $a->id }}" data-available="{{ $a->available_qty }}">
                                    {{ $a->asset_name }} {{ $a->asset_code ? '(' . $a->asset_code . ')' : '' }} — Available: {{ $a->available_qty }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Worker / Mason*</label>
                            <select class="form-select" name="user_id" required>
                                <option value="">Choose worker / mason...</option>
                                @foreach($workers ?? [] as $w)
                                <option value="{{ $w->id }}">
                                    {{ trim(($w->first_name ?? '') . ' ' . ($w->last_name ?? '')) }} {{ $w->employee_code ? '(' . $w->employee_code . ')' : '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Project / Site (Optional)</label>
                            <select class="form-select" name="project_id">
                                <option value="">General / Unassigned</option>
                                @foreach($projects ?? [] as $p)
                                <option value="{{ $p->id }}">{{ $p->project_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Quantity to Issue*</label>
                            <input type="number" min="1" max="100000" step="1" class="form-control" name="issued_qty" value="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Issue Date*</label>
                            <input type="date" class="form-control" name="issue_date" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Expected Return Date</label>
                            <input type="date" class="form-control" name="expected_return_date">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" class="form-control" name="remarks" maxlength="1000" placeholder="Optional note">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4" id="saveIssueBtn">Issue Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Return / Damage / Lost Modal -->
<div class="modal fade" id="returnAssetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form id="returnAssetForm" novalidate>
                @csrf
                <input type="hidden" id="ret_assignment_id">
                <div class="modal-header bg-light">
                    <div>
                        <h5 class="modal-title fw-bold text-dark fs-6 mb-0">Return / Damage / Lost Settlement</h5>
                        <small class="text-muted" id="retSubtitle"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-light border small py-2 mb-3">
                        Pending Units: <strong id="retPendingQty">0</strong> unit(s)
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Returned Good</label>
                            <input type="number" min="0" step="1" class="form-control" name="return_qty" id="ret_qty" data-max-unit="pending units" value="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Damaged</label>
                            <input type="number" min="0" step="1" class="form-control" name="damaged_qty" id="dmg_qty" data-max-unit="pending units" value="0" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Lost / Missing</label>
                            <input type="number" min="0" step="1" class="form-control" name="lost_qty" id="lost_qty" data-max-unit="pending units" value="0" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Settlement Date*</label>
                            <input type="date" class="form-control" name="action_date" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks / Condition Note</label>
                            <input type="text" class="form-control" name="remarks" maxlength="1000" placeholder="e.g. Motor fault, returned ok">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-4" id="confirmReturnBtn">Save Settlement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Transfer Modal -->
<div class="modal fade" id="transferAssetModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form id="transferAssetForm" novalidate>
                @csrf
                <input type="hidden" id="trf_assignment_id">
                <div class="modal-header bg-light">
                    <div>
                        <h5 class="modal-title fw-bold text-dark fs-6 mb-0">Transfer Asset to Worker / Site</h5>
                        <small class="text-muted" id="trfSubtitle"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">New Worker / Mason*</label>
                            <select class="form-select" name="to_user_id" id="trf_to_user_id" required>
                                <option value="">Choose worker...</option>
                                @foreach($workers ?? [] as $w)
                                <option value="{{ $w->id }}">{{ trim(($w->first_name ?? '') . ' ' . ($w->last_name ?? '')) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">New Project / Site</label>
                            <select class="form-select" name="to_project_id" id="trf_to_project_id">
                                <option value="">General / Unassigned</option>
                                @foreach($projects ?? [] as $p)
                                <option value="{{ $p->id }}">{{ $p->project_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Transfer Quantity*</label>
                            <input type="number" min="1" step="1" class="form-control" name="transfer_qty" id="trf_qty" data-max-unit="pending units" value="1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Transfer Date*</label>
                            <input type="date" class="form-control" name="transfer_date" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" class="form-control" name="remarks" maxlength="1000" placeholder="Optional transfer note">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white btn-sm px-4" id="confirmTransferBtn">Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
    let assignmentsTable;

    $(document).ready(function() {
        assignmentsTable = $('#assignmentsTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('am.assignments.datatable') }}",
                data: function(d) {
                    d.user_id = $('#filter_user_id').val();
                    d.project_id = $('#filter_project_id').val();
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
                    columns: [0, 1, 2, 3, 4, 5],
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
                    window.location.href = "{{ route('am.assignments.export.pdf') }}";
                }
            }],
            columns: [{
                    data: 'asset_col',
                    name: 'asset_id'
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
                    data: 'qty_col',
                    name: 'issued_qty'
                },
                {
                    data: 'dates_col',
                    name: 'issue_date'
                },
                {
                    data: 'status_badge',
                    name: 'status',
                    className: 'text-center'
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

        $('#filter_user_id, #filter_project_id, #filter_status').on('change', function() {
            assignmentsTable.ajax.reload();
        });

        $('#issueAssetForm').on('submit', function(e) {
            e.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            const available = Number(fields.asset_id.selectedOptions[0].dataset.available);
            if (fields.issued_qty.valueAsNumber > available) {
                formValidation.fieldError(fields.issued_qty, 'Quantity to Issue cannot exceed the available quantity of ' + available + '.');
                fields.issued_qty.focus();
                return;
            }
            if (fields.expected_return_date.value && fields.expected_return_date.valueAsNumber < fields.issue_date.valueAsNumber) {
                formValidation.fieldError(fields.expected_return_date, 'Expected Return Date must be on or after Issue Date.');
                fields.expected_return_date.focus();
                return;
            }
            const btn = $('#saveIssueBtn');
            btn.prop('disabled', true).text('Issuing...');

            $.ajax({
                url: "{{ route('am.assignments.store') }}",
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Issue Asset');
                    $('#issueAssetModal').modal('hide');
                    $('#issueAssetForm')[0].reset();
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Issue Asset');
                    formValidation.requestError(document.getElementById('issueAssetForm'), xhr, 'Error issuing asset.');
                }
            });
        });

        $(document).on('click', '.returnAssetBtn', function() {
            const pending = parseInt($(this).data('pending'), 10) || 1;
            $('#ret_assignment_id').val($(this).data('id'));
            $('#retSubtitle').text($(this).data('asset') + ' — ' + $(this).data('holder'));
            $('#retPendingQty').text(pending);
            $('#ret_qty').val(pending).attr('max', pending);
            $('#dmg_qty').val(0).attr('max', pending);
            $('#lost_qty').val(0).attr('max', pending);
            $('#returnAssetModal').modal('show');
        });

        $('#returnAssetForm').on('submit', function(e) {
            e.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            const total = fields.return_qty.valueAsNumber + fields.damaged_qty.valueAsNumber + fields.lost_qty.valueAsNumber;
            const pending = Number(fields.return_qty.max);
            if (total === 0 || total > pending) {
                formValidation.formError(this, total === 0
                    ? 'Returned Good, Damaged, and Lost / Missing must add up to at least 1 unit.'
                    : 'Returned Good, Damaged, and Lost / Missing cannot add up to more than ' + pending + ' pending units.');
                fields.return_qty.focus();
                return;
            }
            const id = $('#ret_assignment_id').val();
            const btn = $('#confirmReturnBtn');
            btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "{{ url('am/assignments/return') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Save Settlement');
                    $('#returnAssetModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Save Settlement');
                    formValidation.requestError(document.getElementById('returnAssetForm'), xhr, 'Error saving return.');
                }
            });
        });

        $(document).on('click', '.transferAssetBtn', function() {
            const pending = parseInt($(this).data('pending'), 10) || 1;
            const form = document.getElementById('transferAssetForm');
            form.dataset.fromUser = this.dataset.user_id;
            form.dataset.fromProject = this.dataset.project_id;
            $('#trf_assignment_id').val($(this).data('id'));
            $('#trfSubtitle').text($(this).data('asset') + ' (From: ' + $(this).data('holder') + ')');
            $('#trf_qty').val(1).attr('max', pending);
            $('#trf_to_user_id').val('');
            $('#trf_to_project_id').val($(this).data('project_id') || '');
            $('#transferAssetModal').modal('show');
        });

        $('#transferAssetForm').on('submit', function(e) {
            e.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            if (fields.to_user_id.value === this.dataset.fromUser && fields.to_project_id.value === this.dataset.fromProject) {
                formValidation.formError(this, 'New Worker / Mason or New Project / Site must differ from the current assignment.');
                fields.to_user_id.focus();
                return;
            }
            const id = $('#trf_assignment_id').val();
            const btn = $('#confirmTransferBtn');
            btn.prop('disabled', true).text('Transferring...');

            $.ajax({
                url: "{{ url('am/assignments/transfer') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Transfer');
                    $('#transferAssetModal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Transfer');
                    formValidation.requestError(document.getElementById('transferAssetForm'), xhr, 'Error transferring asset.');
                }
            });
        });

        $(document).on('click', '.deleteAssignmentBtn', function() {
            if (!confirm('Delete this assignment record?')) return;
            const scope = document.getElementById('assignmentsTable').closest('.card-soft');
            formValidation.clear(scope);
            const id = $(this).data('id');
            $.ajax({
                url: "{{ url('am/assignments/delete') }}/" + id,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    if (typeof showAlert === 'function') showAlert('success', res.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    formValidation.requestError(scope, xhr, 'Error deleting assignment.');
                }
            });
        });
    });
</script>
@endsection
