@extends('shared.layouts.app')

@section('content')
<style>
    #am-assignments-table_wrapper .dt-buttons,
    #am-assignments-table_wrapper .dataTables_filter {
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
                <h1 class="view-page-title mb-0"><i class="bi bi-box-arrow-up-right text-primary me-1" aria-hidden="true"></i>Asset Assignments</h1>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="view-page-tools" data-am-table-toolbar>
                        <x-am.table-filter id="am-assignments-filter" label="Filter Assignments">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                <span class="small fw-bold text-dark">Filter Assignments</span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="am-assignments-reset-filters" style="font-size: 0.75rem;">
                                    <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                                </button>
                            </div>
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-assignments-worker-filter">Filter by Worker / Mason</label>
                            <select class="form-select form-select-sm mb-2" id="am-assignments-worker-filter" data-am-report-filter="user_id">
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
                            <select class="form-select form-select-sm mb-2" id="am-assignments-project-filter" data-am-report-filter="project_id">
                                <option value="">All Sites / Projects</option>
                                <option value="none">General (No Site)</option>
                                @foreach($projects ?? [] as $project)
                                <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                @endforeach
                            </select>
                            <label class="form-label small fw-semibold text-muted mb-1" for="am-assignments-status-filter">Filter by Status</label>
                            <select class="form-select form-select-sm" id="am-assignments-status-filter" data-am-report-filter="status">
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
        <div class="modal-content border-0 shadow">
            <form id="am-issue-asset-form" novalidate>
                @csrf
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-box-arrow-right fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="am-issue-asset-modal-title">Issue Asset to Worker / Site</h5>
                            <small class="text-muted">Assign available stock units to a worker or project site.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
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
                                <label class="form-label-joint" for="am-issue-asset-id">Asset / Machine*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="user_id" id="am-issue-user-id" required>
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
                                <label class="form-label-joint" for="am-issue-user-id">Worker / Mason*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="project_id" id="am-issue-project-id">
                                    <option value="" selected>General / Unassigned</option>
                                    @foreach($projects ?? [] as $project)
                                    <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="am-issue-project-id">Project / Site (Optional)</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="number" min="1" max="100000" step="1" class="form-control" name="issued_qty" id="am-issue-qty" value="1" placeholder=" " required>
                                <label class="form-label-joint" for="am-issue-qty">Quantity to Issue*</label>
                            </div>
                            <small class="text-muted d-block mt-1" id="am-issue-qty-hint">Select an asset to see Maximum available quantity.</small>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" name="issue_date" id="am-issue-date" value="{{ now()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}" required>
                                <label class="form-label-joint" for="am-issue-date">Issue Date*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" name="expected_return_date" id="am-issue-expected-return-date" placeholder=" " onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                                <label class="form-label-joint" for="am-issue-expected-return-date">Expected Return Date</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input id="am-handover-condition" class="form-control" name="handover_condition" maxlength="100" value="Good" placeholder=" ">
                                <label class="form-label-joint" for="am-handover-condition">Handover Condition</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="remarks" id="am-issue-remarks" maxlength="1000" placeholder=" ">
                                <label class="form-label-joint" for="am-issue-remarks">Remarks</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="am-save-issue-btn">Issue Asset</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Simple Return / Settlement Modal -->
<div class="modal fade" id="am-return-asset-modal" tabindex="-1" aria-labelledby="am-return-asset-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="am-return-asset-form" novalidate>
                @csrf
                <input type="hidden" id="am-return-assignment-id">
                <input type="hidden" name="return_qty" id="am-return-quantity" value="0">
                <input type="hidden" name="needs_repair_qty" id="am-needs-repair-quantity" value="0">
                <input type="hidden" name="damaged_qty" id="am-damaged-quantity" value="0">
                <input type="hidden" name="lost_qty" id="am-lost-qty" value="0">

                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-arrow-return-left fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="am-return-asset-modal-title">Return / Settle Asset</h5>
                            <small class="text-muted" id="am-return-asset-subtitle"></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-3 p-md-4">
                    <div class="p-2 px-3 rounded border bg-light small mb-3 d-flex justify-content-between align-items-center">
                        <span>In Hand / Pending: <strong id="am-return-pending-quantity">0</strong> unit(s)</span>
                        <span class="text-muted" id="am-return-remaining-label">Remaining: 0</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" id="am-settlement-type" required>
                                    <option value="return_qty" selected>Returned Good</option>
                                    <option value="needs_repair_qty">Needs Repair</option>
                                    <option value="damaged_qty">Damaged</option>
                                    <option value="lost_qty">Lost / Missing</option>
                                </select>
                                <label class="form-label-joint" for="am-settlement-type">Condition / Action*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="number" min="1" step="1" class="form-control" id="am-settlement-qty" value="1" placeholder=" " required>
                                <label class="form-label-joint" for="am-settlement-qty">Quantity*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" name="action_date" id="am-settlement-date" value="{{ now()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}" required>
                                <label class="form-label-joint" for="am-settlement-date">Settlement Date*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="remarks" id="am-settlement-remarks" maxlength="1000" placeholder=" ">
                                <label class="form-label-joint" for="am-settlement-remarks">Remarks</label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="am-confirm-return-btn">Save Return</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Transfer Modal -->
<div class="modal fade" id="am-transfer-asset-modal" tabindex="-1" aria-labelledby="am-transfer-asset-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="am-transfer-asset-form" novalidate>
                @csrf
                <input type="hidden" id="am-transfer-assignment-id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-info-subtle text-info p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-arrow-left-right fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="am-transfer-asset-modal-title">Transfer Asset to Worker / Site</h5>
                            <small class="text-muted" id="am-transfer-asset-subtitle"></small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="to_user_id" id="am-transfer-to-user-id" required>
                                    @foreach($workers ?? [] as $worker)
                                    @php
                                    $workerName = trim(($worker->first_name ?? '') . ' ' . ($worker->last_name ?? ''));
                                    $workerRole = collect([$worker->employee_code, $worker->designation])->filter()->implode(' / ');
                                    @endphp
                                    <option value="{{ $worker->id }}">{{ $workerName }}{{ $workerRole ? ' (' . $workerRole . ')' : '' }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="am-transfer-to-user-id">New Worker / Mason*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="to_project_id" id="am-transfer-to-project-id">
                                    <option value="" selected>Select Project</option>
                                    @foreach($projects ?? [] as $project)
                                    <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="am-transfer-to-project-id">New Project / Site</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="number" min="1" step="1" class="form-control" name="transfer_qty" id="am-transfer-quantity" data-max-unit="pending units" value="1" placeholder=" " required>
                                <label class="form-label-joint" for="am-transfer-quantity">Transfer Quantity*</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" name="transfer_date" id="am-transfer-date" value="{{ now()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}" required>
                                <label class="form-label-joint" for="am-transfer-date">Transfer Date*</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="remarks" id="am-transfer-remarks" maxlength="1000" placeholder=" ">
                                <label class="form-label-joint" for="am-transfer-remarks">Remarks</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-info text-white" id="am-confirm-transfer-btn">Transfer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 4. Void Assignment Modal -->
<div class="modal fade" id="am-void-assignment-modal" tabindex="-1" aria-labelledby="am-void-assignment-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="am-void-assignment-modal-title">Void Assignment?</h5>
                        <small class="text-muted">Pending units will return to available stock.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-2" id="am-void-assignment-subtitle"></p>
                <p class="text-muted mb-0">Void this assignment and restore its pending units to available stock?</p>
                <input type="hidden" id="am-void-assignment-id">
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="am-confirm-void-assignment-btn">Void Assignment</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const filterSelectors = [
            '#am-assignments-worker-filter',
            '#am-assignments-project-filter',
            '#am-assignments-status-filter'
        ];

        function syncAssignmentsFilterIndicator() {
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

            const $wrap = $('#am-assignments-filter').closest('.card-edge-filter-wrap');
            const $btn = $wrap.find('.card-edge-filter-btn').first();
            if (!$btn.length) return;

            let $badge = $btn.find('.filter-active-badge');
            if (!$badge.length) {
                $badge = $('<span class="filter-active-badge" id="assignmentsFilterActiveCount">0</span>');
                $btn.append($badge);
            }

            const $resetBtn = $('#am-assignments-reset-filters');

            if (activeCount > 0) {
                $btn.addClass('has-active-filters').attr('title', `Filter Assignments (${activeCount} active)`);
                $badge.text(activeCount);
                $resetBtn.removeClass('d-none');
            } else {
                $btn.removeClass('has-active-filters').attr('title', 'Filter Assignments');
                $badge.text('0');
                $resetBtn.addClass('d-none');
            }
        }

        function getOptionAvailableQty(optionEl) {
            if (!optionEl || !optionEl.length) return 0;
            const attrVal = optionEl.attr('data-available');
            if (attrVal !== undefined && attrVal !== '') {
                return Number(attrVal) || 0;
            }
            const match = optionEl.text().match(/Available:\s*(\d+)/i);
            return match ? Number(match[1]) || 0 : 0;
        }

        function syncIssueQtyLimit(clampValue) {
            const selectedOpt = $('#am-issue-asset-id').find('option:selected');
            const avail = getOptionAvailableQty(selectedOpt);
            const qtyInput = $('#am-issue-qty');
            const hintEl = $('#am-issue-qty-hint');

            if (!selectedOpt.val() || avail <= 0) {
                qtyInput.attr('max', 100000);
                hintEl.text('Select an asset to see Maximum available quantity.');
                return;
            }

            qtyInput.attr('max', avail);
            hintEl.text('Maximum available quantity: ' + avail);

            const currentVal = Number(qtyInput.val());
            if (clampValue && Number.isFinite(currentVal) && currentVal > avail) {
                qtyInput.val(avail);
                if (typeof formValidation !== 'undefined') {
                    formValidation.fieldError(qtyInput[0], 'Quantity to Issue cannot exceed the Maximum available quantity of ' + avail + '.');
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
            if (/Available:\s*\d+/i.test(currentText)) {
                option.text(currentText.replace(/Available:\s*\d+/i, 'Available: ' + avail));
            }
            if ($('#am-issue-asset-id').val() === String(assetId)) {
                syncIssueQtyLimit(true);
            }
        }

        function syncTransferWorkerOptions(fromUserId) {
            const select = $('#am-transfer-to-user-id');
            const currentVal = String(select.val() || '');
            const excludedId = fromUserId !== undefined && fromUserId !== null ? String(fromUserId) : '';

            select.find('option').each(function() {
                const optVal = String($(this).val() || '');
                if (optVal === '') {
                    $(this).show().prop('disabled', false);
                    return;
                }
                const isSameUser = excludedId !== '' && optVal === excludedId;
                $(this).toggle(!isSameUser).prop('disabled', isSameUser);
            });

            if (currentVal !== '' && currentVal === excludedId) {
                select.val('');
            }
        }

        function syncSettlementInputs() {
            const pending = Number($('#am-settlement-qty').attr('max') || 1);
            let qty = parseInt($('#am-settlement-qty').val(), 10);
            if (!Number.isFinite(qty) || qty < 1) {
                qty = 1;
            }
            if (qty > pending) {
                qty = pending;
                $('#am-settlement-qty').val(pending);
            }

            const type = $('#am-settlement-type').val() || 'return_qty';
            $('#am-return-quantity').val(type === 'return_qty' ? qty : 0);
            $('#am-needs-repair-quantity').val(type === 'needs_repair_qty' ? qty : 0);
            $('#am-damaged-quantity').val(type === 'damaged_qty' ? qty : 0);
            $('#am-lost-qty').val(type === 'lost_qty' ? qty : 0);

            $('#am-return-remaining-label').text('Remaining after save: ' + Math.max(0, pending - qty));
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

        $('#am-assignments-filter').on('click', function(e) {
            e.stopPropagation();
        });

        $('#am-assignments-worker-filter, #am-assignments-project-filter, #am-assignments-status-filter').on('change', function() {
            syncAssignmentsFilterIndicator();
            assignmentsTable.ajax.reload();
        });

        $('#am-assignments-reset-filters').on('click', function(e) {
            e.stopPropagation();
            $('#am-assignments-worker-filter, #am-assignments-project-filter, #am-assignments-status-filter').val('');
            syncAssignmentsFilterIndicator();
            assignmentsTable.ajax.reload();
        });

        syncAssignmentsFilterIndicator();

        $('#am-issue-asset-form').on('submit', function(event) {
            event.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            const selectedOption = $('#am-issue-asset-id').find('option:selected');
            const available = getOptionAvailableQty(selectedOption);
            if (fields.issued_qty.valueAsNumber > available) {
                fields.issued_qty.value = available;
                formValidation.fieldError(fields.issued_qty, 'Quantity to Issue cannot exceed the Maximum available quantity of ' + available + '.');
                fields.issued_qty.focus();
                return;
            }
            if (fields.expected_return_date.value && fields.expected_return_date.valueAsNumber < fields.issue_date.valueAsNumber) {
                formValidation.fieldError(fields.expected_return_date, 'Expected Return Date must be on or after Issue Date.');
                fields.expected_return_date.focus();
                return;
            }
            const issuedAssetId = fields.asset_id.value;
            const issuedQty = Number(fields.issued_qty.valueAsNumber || 0);
            const fallbackAvail = Math.max(0, available - issuedQty);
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
                    const latestAvail = (response && response.available_qty !== undefined && response.available_qty !== null) ?
                        response.available_qty :
                        fallbackAvail;
                    syncIssueAssetDropdown(response.asset_id || issuedAssetId, latestAvail);
                    syncIssueQtyLimit(false);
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
            const form = document.getElementById('am-return-asset-form');
            if (typeof formValidation !== 'undefined') formValidation.clear(form);

            $('#am-return-assignment-id').val($(this).data('id'));
            $('#am-return-asset-subtitle').text($(this).data('asset') + ' — ' + $(this).data('holder'));
            $('#am-return-pending-quantity').text(pending);
            $('#am-settlement-type').val('return_qty');
            $('#am-settlement-qty').attr('max', pending).val(pending);
            $('#am-settlement-remarks').val('');
            syncSettlementInputs();
            $('#am-return-asset-modal').modal('show');
        });

        $('#am-settlement-type, #am-settlement-qty').on('change input', syncSettlementInputs);

        $('#am-return-asset-form').on('submit', function(event) {
            event.preventDefault();
            syncSettlementInputs();
            if (!formValidation.validate(this)) return;

            const pending = Number($('#am-settlement-qty').attr('max') || 1);
            const qty = parseInt($('#am-settlement-qty').val(), 10) || 0;
            if (qty < 1 || qty > pending) {
                formValidation.formError(this, 'Quantity must be between 1 and ' + pending + ' pending unit(s).');
                $('#am-settlement-qty').focus();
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
                    actionButton.prop('disabled', false).text('Save Return');
                    $('#am-return-asset-modal').modal('hide');
                    syncIssueAssetDropdown(response.asset_id, response.available_qty);
                    if (typeof showAlert === 'function') showAlert('success', response.message);
                    assignmentsTable.ajax.reload(null, false);
                },
                error: function(xhr) {
                    actionButton.prop('disabled', false).text('Save Return');
                    formValidation.requestError(document.getElementById('am-return-asset-form'), xhr, 'Error saving return.');
                }
            });
        });

        $(document).on('click', '.am-transfer-asset', function() {
            const pending = parseInt($(this).data('pending'), 10) || 1;
            const form = document.getElementById('am-transfer-asset-form');
            const fromUser = String(this.dataset.user_id || '');
            const fromProject = String(this.dataset.project_id || '');

            form.dataset.fromUser = fromUser;
            form.dataset.fromProject = fromProject;

            $('#am-transfer-assignment-id').val($(this).data('id'));
            $('#am-transfer-asset-subtitle').text($(this).data('asset') + ' (From: ' + $(this).data('holder') + ')');
            $('#am-transfer-quantity').val(1).attr('max', pending);
            $('#am-transfer-to-user-id').val('');
            syncTransferWorkerOptions(fromUser);
            $('#am-transfer-to-project-id').val(fromProject);
            $('#am-transfer-asset-modal').modal('show');
        });

        $('#am-transfer-asset-form').on('submit', function(event) {
            event.preventDefault();
            if (!formValidation.validate(this)) return;

            const fields = this.elements;
            if (String(fields.to_user_id.value) === String(this.dataset.fromUser || '') &&
                String(fields.to_project_id.value || '') === String(this.dataset.fromProject || '')) {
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
            const modal = document.getElementById('am-void-assignment-modal');
            if (typeof formValidation !== 'undefined') formValidation.clear(modal);
            $('#am-void-assignment-id').val($(this).data('id'));
            const assetLabel = $(this).data('asset') || '';
            const holderLabel = $(this).data('holder') || '';
            $('#am-void-assignment-subtitle').text(
                assetLabel && holderLabel ? assetLabel + ' — ' + holderLabel : (assetLabel || holderLabel)
            );
            $('#am-void-assignment-modal').modal('show');
        });

        $('#am-confirm-void-assignment-btn').on('click', function() {
            const modal = document.getElementById('am-void-assignment-modal');
            if (typeof formValidation !== 'undefined') formValidation.clear(modal);
            const assignmentId = $('#am-void-assignment-id').val();
            const actionButton = $(this);
            actionButton.prop('disabled', true).text('Voiding...');

            $.ajax({
                url: @js(route('am.assignments.destroy', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assignmentId)),
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function() {
                    window.location.reload();
                },
                error: function(xhr) {
                    actionButton.prop('disabled', false).text('Void Assignment');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(modal, xhr, 'Error voiding assignment.');
                    }
                }
            });
        });
    });
</script>
@endsection