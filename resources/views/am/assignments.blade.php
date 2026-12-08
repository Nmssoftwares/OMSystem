@extends('am.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0"><i class="bi bi-box-arrow-up-right text-primary me-1" aria-hidden="true"></i>Asset Assignments</h1>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="view-page-tools" data-am-table-toolbar>
                        <x-am.table-filter id="am-assignments-filter" label="Filter Assignments">
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-assignments-worker-filter">Filter by Worker / Mason</label>
                            <select class="form-select mb-2" id="am-assignments-worker-filter" data-am-report-filter="user_id">
                                <option value="">All Workers / Masons</option>
                                @foreach($workers ?? [] as $worker)
                                @php
                                $workerName = trim(($worker->first_name ?? '') . ' ' . ($worker->last_name ?? ''));
                                $workerMeta = collect([$worker->employee_code, $worker->designation])->filter()->implode(' &middot; ');
                                @endphp
                                <option value="{{ $worker->id }}">{{ $workerName }}{{ $workerMeta ? ' (' . strip_tags(str_replace('&middot;', '/', $workerMeta)) . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-assignments-project-filter">Filter by Project / Site</label>
                            <select class="form-select mb-2" id="am-assignments-project-filter" data-am-report-filter="project_id">
                                <option value="">All Sites / Projects</option>
                                <option value="none">General (No Site)</option>
                                @foreach($projects ?? [] as $project)
                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-assignments-status-filter">Filter by Status</label>
                            <select class="form-select" id="am-assignments-status-filter" data-am-report-filter="status">
                                <option value="">All Statuses</option>
                                @foreach($statusMeta ?? [] as $status => $metadata)
                                <option value="{{ $status }}">{{ $metadata['label'] }}</option>
                                @endforeach
                            </select>
                        </x-am.table-filter>
                    </div>
                    <button type="button" title="Issue Asset" aria-label="Issue Asset" class="btn view-page-action" data-bs-toggle="modal" data-bs-target="#am-issue-asset-modal"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Issue Asset</button>
                </div>
            </header>
            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="am-assignments-table">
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
<div class="modal fade" id="am-issue-asset-modal" tabindex="-1" aria-labelledby="am-issue-asset-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form id="am-issue-asset-form" novalidate>
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="am-issue-asset-modal-title">
                        <i class="bi bi-box-arrow-right me-1 text-primary"></i> Issue Asset to Worker / Site
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="am-issue-asset-id">Asset / Machine*</label>
                            <select class="form-select" name="asset_id" id="am-issue-asset-id" required>
                                <option value="">Choose asset...</option>
                                @foreach($assets ?? [] as $asset)
                                @if((int) $asset->status === 1 && (int) $asset->available_qty > 0)
                                <option value="{{ $asset->id }}" data-available="{{ (int) $asset->available_qty }}">
                                    {{ $asset->asset_name }} {{ $asset->asset_code ? '(' . $asset->asset_code . ')' : '' }}{{ $asset->serial_number ? ' [SN: ' . $asset->serial_number . ']' : '' }} — Available: {{ (int) $asset->available_qty }}
                                </option>
                                @endif
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Worker / Mason*</label>
                            <select class="form-select" name="user_id" required>
                                <option value="">Choose worker / mason...</option>
                                @foreach($workers ?? [] as $worker)
                                @php
                                $workerName = trim(($worker->first_name ?? '') . ' ' . ($worker->last_name ?? ''));
                                $workerRole = collect([$worker->employee_code, $worker->designation])->filter()->implode(' / ');
                                @endphp
                                <option value="{{ $worker->id }}">
                                    {{ $workerName }}{{ $workerRole ? ' (' . $workerRole . ')' : '' }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Project / Site (Optional)</label>
                            <select class="form-select" name="project_id">
                                <option value="">General / Unassigned</option>
                                @foreach($projects ?? [] as $project)
                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="am-issue-qty">Quantity to Issue*</label>
                            <input type="number" min="1" max="100000" step="1" class="form-control" name="issued_qty" id="am-issue-qty" value="1" required>
                            <small class="text-muted d-block mt-1" id="am-issue-qty-hint">Select an asset to see max available quantity.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Issue Date*</label>
                            <input type="date" class="form-control" name="issue_date" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Expected Return Date</label>
                            <input type="date" class="form-control" name="expected_return_date">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="am-handover-condition">Handover Condition</label>
                            <input id="am-handover-condition" class="form-control" name="handover_condition" maxlength="100" value="Good">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" class="form-control" name="remarks" maxlength="1000" placeholder="Optional note">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="am-save-issue-btn">Issue Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Return / Damage / Lost Modal -->
<div class="modal fade" id="am-return-asset-modal" tabindex="-1" aria-labelledby="am-return-asset-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="am-return-asset-form" novalidate>
                @csrf
                <input type="hidden" id="am-return-assignment-id">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="am-return-asset-modal-title">Return / Damage / Lost Settlement</h5>
                        <small class="text-muted" id="am-return-asset-subtitle"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-light border small py-2 mb-3">
                        Pending Units: <strong id="am-return-pending-quantity">0</strong> unit(s)
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Returned Good</label>
                            <input type="number" min="0" step="1" class="form-control" name="return_qty" id="am-return-quantity" data-max-unit="pending units" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="am-needs-repair-quantity">Needs Repair</label>
                            <input type="number" min="0" step="1" class="form-control" name="needs_repair_qty" id="am-needs-repair-quantity" data-max-unit="pending units" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Damaged</label>
                            <input type="number" min="0" step="1" class="form-control" name="damaged_qty" id="am-damaged-quantity" data-max-unit="pending units" value="0" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Lost / Missing</label>
                            <input type="number" min="0" step="1" class="form-control" name="lost_qty" id="am-lost-qty" data-max-unit="pending units" value="0" required>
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
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="am-confirm-return-btn">Save Settlement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Transfer Modal -->
<div class="modal fade" id="am-transfer-asset-modal" tabindex="-1" aria-labelledby="am-transfer-asset-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="am-transfer-asset-form" novalidate>
                @csrf
                <input type="hidden" id="am-transfer-assignment-id">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="am-transfer-asset-modal-title">Transfer Asset to Worker / Site</h5>
                        <small class="text-muted" id="am-transfer-asset-subtitle"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">New Worker / Mason*</label>
                            <select class="form-select" name="to_user_id" id="am-transfer-to-user-id" required>
                                <option value="">Choose worker...</option>
                                @foreach($workers ?? [] as $worker)
                                @php
                                $workerName = trim(($worker->first_name ?? '') . ' ' . ($worker->last_name ?? ''));
                                $workerRole = collect([$worker->employee_code, $worker->designation])->filter()->implode(' / ');
                                @endphp
                                <option value="{{ $worker->id }}">{{ $workerName }}{{ $workerRole ? ' (' . $workerRole . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">New Project / Site</label>
                            <select class="form-select" name="to_project_id" id="am-transfer-to-project-id">
                                <option value="">General / Unassigned</option>
                                @foreach($projects ?? [] as $project)
                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Transfer Quantity*</label>
                            <input type="number" min="1" step="1" class="form-control" name="transfer_qty" id="am-transfer-quantity" data-max-unit="pending units" value="1" required>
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
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white" id="am-confirm-transfer-btn">Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        function syncIssueQtyLimit(clampValue) {
            const selectedOpt = $('#am-issue-asset-id').find('option:selected');
            const avail = Number(selectedOpt.data('available') || 0);
            const qtyInput = $('#am-issue-qty');
            const hintEl = $('#am-issue-qty-hint');

            if (!selectedOpt.val() || avail <= 0) {
                qtyInput.attr('max', 100000);
                hintEl.text('Select an asset to see max available quantity.');
                return;
            }

            qtyInput.attr('max', avail);
            hintEl.text('Maximum available quantity: ' + avail);

            const currentVal = Number(qtyInput.val());
            if (clampValue && Number.isFinite(currentVal) && currentVal > avail) {
                qtyInput.val(avail);
                if (typeof formValidation !== 'undefined') {
                    formValidation.fieldError(qtyInput[0], 'Maximum allowed quantity for this asset is ' + avail + '.');
                }
            }
        }

        function syncIssueAssetDropdown(assetId, availableQty) {
            if (!assetId) return;
            const avail = Number(availableQty || 0);
            const option = $('#am-issue-asset-id option[value="' + String(assetId) + '"]');
            if (!option.length) return;

            if (avail <= 0) {
                if ($('#am-issue-asset-id').val() === String(assetId)) {
                    $('#am-issue-asset-id').val('');
                }
                option.remove();
                syncIssueQtyLimit(false);
                return;
            }

            option.attr('data-available', avail);
            const currentText = option.text();
            if (/Available:\s*\d+/.test(currentText)) {
                option.text(currentText.replace(/Available:\s*\d+/, 'Available: ' + avail));
            }
            if ($('#am-issue-asset-id').val() === String(assetId)) {
                syncIssueQtyLimit(true);
            }
        }

        $('#am-issue-asset-id').on('change', function() {
            syncIssueQtyLimit(true);
        });

        $('#am-issue-qty').on('input change', function() {
            syncIssueQtyLimit(true);
        });

        $('#am-issue-asset-modal').on('shown.bs.modal', function() {
            syncIssueQtyLimit(true);
        });

        const assignmentsTable = $('#am-assignments-table').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('am.assignments.datatable') }}",
                data: function(requestData) {
                    requestData.user_id = $('#am-assignments-worker-filter').val();
                    requestData.project_id = $('#am-assignments-project-filter').val();
                    requestData.status = $('#am-assignments-status-filter').val();
                }
            },
            dom: '<"d-none"f>rtip',
            initComplete: function() {
                mountAmTableControls(this.api(), {
                    excelColumns: [0, 1, 2, 3, 4, 5],
                    pdfUrl: @js(route('am.assignments.export.pdf'))
                });
            },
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

        $('#am-assignments-worker-filter, #am-assignments-project-filter, #am-assignments-status-filter').on('change', function() {
            assignmentsTable.ajax.reload();
        });

        $('#am-issue-asset-form').on('submit', function(event) {
            event.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            const selectedOption = fields.asset_id.selectedOptions && fields.asset_id.selectedOptions[0];
            const available = Number(selectedOption && selectedOption.dataset.available ? selectedOption.dataset.available : 0);
            if (fields.issued_qty.valueAsNumber > available) {
                fields.issued_qty.value = available;
                formValidation.fieldError(fields.issued_qty, 'Quantity to Issue cannot exceed the available quantity of ' + available + '.');
                fields.issued_qty.focus();
                return;
            }
            if (fields.expected_return_date.value && fields.expected_return_date.valueAsNumber < fields.issue_date.valueAsNumber) {
                formValidation.fieldError(fields.expected_return_date, 'Expected Return Date must be on or after Issue Date.');
                fields.expected_return_date.focus();
                return;
            }
            const actionButton = $('#am-save-issue-btn');
            actionButton.prop('disabled', true).text('Issuing...');

            $.ajax({
                url: "{{ route('am.assignments.store') }}",
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    actionButton.prop('disabled', false).text('Issue Asset');
                    $('#am-issue-asset-modal').modal('hide');
                    $('#am-issue-asset-form')[0].reset();
                    syncIssueQtyLimit(false);
                    syncIssueAssetDropdown(response.asset_id, response.available_qty);
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    actionButton.prop('disabled', false).text('Issue Asset');
                    formValidation.requestError(document.getElementById('am-issue-asset-form'), xhr, 'Error issuing asset.');
                }
            });
        });

        $(document).on('click', '.am-return-asset', function() {
            const pending = parseInt($(this).data('pending'), 10) || 1;
            $('#am-return-assignment-id').val($(this).data('id'));
            $('#am-return-asset-subtitle').text($(this).data('asset') + ' — ' + $(this).data('holder'));
            $('#am-return-pending-quantity').text(pending);
            $('#am-return-quantity').val(pending).attr('max', pending);
            $('#am-needs-repair-quantity').val(0).attr('max', pending);
            $('#am-damaged-quantity').val(0).attr('max', pending);
            $('#am-lost-qty').val(0).attr('max', pending);
            $('#am-return-asset-modal').modal('show');
        });

        $('#am-return-asset-form').on('submit', function(event) {
            event.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            const total = fields.return_qty.valueAsNumber + fields.needs_repair_qty.valueAsNumber + fields.damaged_qty.valueAsNumber + fields.lost_qty.valueAsNumber;
            const pending = Number(fields.return_qty.max);
            if (total === 0 || total > pending) {
                formValidation.formError(this, total === 0 ?
                    'Good, Needs Repair, Damaged, and Lost / Missing must add up to at least 1 unit.' :
                    'Returned Good, Needs Repair, Damaged, and Lost / Missing cannot add up to more than ' + pending + ' pending units.');
                fields.return_qty.focus();
                return;
            }
            const assignmentId = $('#am-return-assignment-id').val();
            const actionButton = $('#am-confirm-return-btn');
            actionButton.prop('disabled', true).text('Saving...');

            $.ajax({
                url: @js(route('am.assignments.return', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assignmentId)),
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    actionButton.prop('disabled', false).text('Save Settlement');
                    $('#am-return-asset-modal').modal('hide');
                    syncIssueAssetDropdown(response.asset_id, response.available_qty);
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    actionButton.prop('disabled', false).text('Save Settlement');
                    formValidation.requestError(document.getElementById('am-return-asset-form'), xhr, 'Error saving return.');
                }
            });
        });

        $(document).on('click', '.am-transfer-asset', function() {
            const pending = parseInt($(this).data('pending'), 10) || 1;
            const form = document.getElementById('am-transfer-asset-form');
            form.dataset.fromUser = this.dataset.user_id;
            form.dataset.fromProject = this.dataset.project_id;
            $('#am-transfer-assignment-id').val($(this).data('id'));
            $('#am-transfer-asset-subtitle').text($(this).data('asset') + ' (From: ' + $(this).data('holder') + ')');
            $('#am-transfer-quantity').val(1).attr('max', pending);
            $('#am-transfer-to-user-id').val('');
            $('#am-transfer-to-project-id').val($(this).data('project_id') || '');
            $('#am-transfer-asset-modal').modal('show');
        });

        $('#am-transfer-asset-form').on('submit', function(event) {
            event.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            if (fields.to_user_id.value === this.dataset.fromUser && fields.to_project_id.value === this.dataset.fromProject) {
                formValidation.formError(this, 'New Worker / Mason or New Project / Site must differ from the current assignment.');
                fields.to_user_id.focus();
                return;
            }
            const assignmentId = $('#am-transfer-assignment-id').val();
            const actionButton = $('#am-confirm-transfer-btn');
            actionButton.prop('disabled', true).text('Transferring...');

            $.ajax({
                url: @js(route('am.assignments.transfer', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assignmentId)),
                type: 'POST',
                data: $(this).serialize(),
                success: function(response) {
                    actionButton.prop('disabled', false).text('Transfer');
                    $('#am-transfer-asset-modal').modal('hide');
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    actionButton.prop('disabled', false).text('Transfer');
                    formValidation.requestError(document.getElementById('am-transfer-asset-form'), xhr, 'Error transferring asset.');
                }
            });
        });

        $(document).on('click', '.am-delete-assignment', function() {
            if (!confirm('Void this assignment and restore its pending units to available stock?')) return;
            const scope = document.getElementById('am-assignments-table').closest('.card-soft');
            formValidation.clear(scope);
            const assignmentId = $(this).data('id');
            $.ajax({
                url: @js(route('am.assignments.destroy', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assignmentId)),
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    syncIssueAssetDropdown(response.asset_id, response.available_qty);
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    formValidation.requestError(scope, xhr, 'Error voiding assignment.');
                }
            });
        });
    });
</script>
@endsection