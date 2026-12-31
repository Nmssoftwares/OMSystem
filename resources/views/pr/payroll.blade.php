@extends('shared.layouts.app')

@section('styles')
<style>
    .pr-summary-card {
        background: #ffffff;
        padding: 14px 16px;
        border-radius: 12px;
        border: 1px solid rgba(15, 23, 42, 0.08);
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
    }

    .pr-summary-val {
        font-variant-numeric: tabular-nums;
    }

    #payrollTable_wrapper .dt-buttons,
    #payrollTable_wrapper .dataTables_filter {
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

    [data-theme="dark"] .pr-summary-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }

    [data-theme="dark"] .card-edge-filter-btn .filter-active-badge {
        box-shadow: 0 0 0 2px #1e293b;
    }
</style>
@endsection

@section('content')
<section class="section">
    <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="view-page-title mb-0"><i class="bi bi-cash-coin text-primary me-1" aria-hidden="true"></i>Payroll</h1>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                <div id="payrollSearchControl"></div>
                <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export payroll">
                    <a href="{{ route('pr.payroll.export.excel', ['month' => $selectedMonth]) }}" class="btn">
                        <i class="bi bi-file-earmark-excel text-success"></i> Excel
                    </a>
                    <a href="{{ route('pr.payroll.export.pdf', ['month' => $selectedMonth]) }}" class="btn">
                        <i class="bi bi-file-earmark-pdf text-danger"></i> PDF
                    </a>
                </div>
            </div>
            <form method="GET" action="{{ route('pr.payroll.index') }}" id="payrollMonthForm" class="d-flex align-items-center gap-2">
                <label class="small fw-semibold text-muted mb-0" for="filter_payroll_month">Month:</label>
                <input
                    type="month"
                    name="month"
                    id="filter_payroll_month"
                    class="form-control no-type-date"
                    value="{{ $selectedMonth }}"
                    max="{{ $maxMonth }}">
            </form>
            <button type="button" class="btn view-page-action" id="generatePayrollBtn">
                <i class="bi bi-calculator me-1"></i> Generate / Sync ({{ $monthLabel }})
            </button>
            <div class="card-edge-filter-wrap">
                <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Payroll" aria-label="Filter Payroll" aria-expanded="false" aria-controls="customFilterMenu">
                    <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                    <span class="filter-active-badge" id="payrollFilterActiveCount">0</span>
                </button>
                <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                    <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                        <span class="small fw-bold text-dark">Filter Payroll</span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="resetPayrollFiltersBtn" style="font-size: 0.75rem;">
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                        </button>
                    </div>

                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-muted mb-1" for="roleFilter">Role</label>
                        <select class="form-select form-select-sm" id="roleFilter">
                            <option value="">All Roles</option>
                            <option value="2">Admin</option>
                            <option value="3">Worker / Employee</option>
                        </select>
                    </div>

                    <div>
                        <label class="form-label small fw-semibold text-muted mb-1" for="statusFilter">Status</label>
                        <select class="form-select form-select-sm" id="statusFilter">
                            <option value="">All Statuses</option>
                            <option value="0">Pending</option>
                            <option value="1">Paid</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Summary Strip -->
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6">
            <div class="pr-summary-card h-100">
                <small class="text-muted text-uppercase fw-bold d-block">Gross Wage</small>
                <h5 class="fw-bold text-dark mb-0 pr-summary-val">&#8377;{{ number_format((float) ($summary->total_gross ?? 0), 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="pr-summary-card h-100">
                <small class="text-muted text-uppercase fw-bold d-block">Advance Deducted</small>
                <h5 class="fw-bold text-danger mb-0 pr-summary-val">&#8377;{{ number_format((float) ($summary->total_advance ?? 0), 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="pr-summary-card h-100">
                <small class="text-muted text-uppercase fw-bold d-block">Paid Amount</small>
                <h5 class="fw-bold text-success mb-0 pr-summary-val">&#8377;{{ number_format((float) ($summary->paid_amount ?? 0), 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="pr-summary-card h-100">
                <small class="text-muted text-uppercase fw-bold d-block">Pending Payable</small>
                <h5 class="fw-bold text-warning mb-0 pr-summary-val">&#8377;{{ number_format((float) ($summary->pending_amount ?? 0), 2) }}</h5>
            </div>
        </div>
    </div>

    <!-- Payroll DataTable Card -->
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft datatable-card shadow-sm position-relative">
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="payrollTable">
                        <thead>
                            <tr>
                                <th>Employee / Staff</th>
                                <th class="text-center">Day Units</th>
                                <th class="text-end">Daily Rate</th>
                                <th class="text-end">Gross Wage</th>
                                <th class="text-end">Advance</th>
                                <th class="text-end">Net Payable</th>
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

<!-- Settle & Mark Paid Modal -->
<div class="modal fade" id="payPayrollModal" tabindex="-1" aria-labelledby="payPayrollModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="payPayrollForm">
                @csrf
                <input type="hidden" id="pay_payroll_id">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="payPayrollModalTitle">Settle &amp; Mark Paid</h5>
                        <small class="text-muted" id="payStaffName"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex justify-content-between small mb-2 p-2 bg-light rounded">
                        <span>Gross Wage:</span>
                        <strong id="payGrossDisplay">&#8377;0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between small mb-3 p-2 bg-warning-subtle rounded" id="payCarryForwardRow" style="display: none !important;">
                        <span class="text-dark fw-semibold">Balance Carried Forward:</span>
                        <strong class="text-danger" id="payCarryForwardDisplay">&#8377;0.00</strong>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Advance Deducted (&#8377;)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="pay_advance" name="advance_deducted" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Bonus / Allowance (&#8377;)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="pay_bonus" name="bonus_amount" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Mode*</label>
                            <select class="form-select" id="pay_mode" name="payment_mode" required>
                                @foreach($paymentModes ?? ['Cash', 'Bank Transfer', 'UPI', 'Cheque'] as $mode)
                                <option value="{{ $mode }}">{{ $mode }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Paid Date*</label>
                            <input type="date" class="form-control" id="pay_date" name="paid_date" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-12" id="payCashBalanceWrap">
                            <div class="small text-muted bg-light border rounded px-2 py-1">
                                Cash on Hand: <strong class="text-success">&#8377;{{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</strong>
                            </div>
                        </div>
                        <div class="col-12" id="payBankAccountWrap" style="display: none;">
                            <label class="form-label small fw-semibold">Company Bank Account*</label>
                            <select class="form-select" id="pay_bank_account_id" name="bank_account_id">
                                <option value="">Choose bank account...</option>
                                @foreach($bankAccounts ?? [] as $acc)
                                <option value="{{ $acc->id }}">
                                    {{ $acc->bank_name }} ({{ $acc->account_number }}) — &#8377;{{ number_format((float) $acc->current_balance, 2) }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Remarks</label>
                            <input type="text" class="form-control" id="pay_remarks" name="remarks" placeholder="Optional note / voucher ref">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <span class="fw-semibold text-dark">Net Payable:</span>
                        <h5 class="fw-bold text-success mb-0" id="payNetDisplay">&#8377;0.00</h5>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="confirmPayBtn">Mark Paid</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let payrollTable;
    let currentModalGross = 0;

    $(document).ready(function() {
        const filterSelectors = ['#roleFilter', '#statusFilter'];

        function syncFilterActiveState() {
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

            const $btn = $('#customFilterToggleBtn');
            const $badge = $('#payrollFilterActiveCount');
            const $resetBtn = $('#resetPayrollFiltersBtn');

            if (activeCount > 0) {
                $btn.addClass('has-active-filters is-filtered').attr('title', `Filter Payroll (${activeCount} active)`);
                $badge.text(activeCount);
                $resetBtn.removeClass('d-none');
            } else {
                $btn.removeClass('has-active-filters is-filtered').attr('title', 'Filter Payroll');
                $badge.text('0');
                $resetBtn.addClass('d-none');
            }
        }

        function syncBankAccountField() {
            const mode = $('#pay_mode').val();
            const needsBank = ['Bank Transfer', 'UPI', 'Cheque'].includes(mode);
            $('#payBankAccountWrap').toggle(needsBank);
            $('#payCashBalanceWrap').toggle(!needsBank);
            $('#pay_bank_account_id').prop('required', needsBank);
            if (!needsBank) {
                $('#pay_bank_account_id').val('');
            }
        }

        function recalcModalNet() {
            const adv = parseFloat($('#pay_advance').val()) || 0;
            const bonus = parseFloat($('#pay_bonus').val()) || 0;
            const net = currentModalGross + bonus - adv;
            $('#payNetDisplay')
                .text('₹' + net.toFixed(2))
                .toggleClass('text-danger', net < 0)
                .toggleClass('text-success', net >= 0);
        }

        payrollTable = $('#payrollTable').DataTable({
            processing: true,
            serverSide: true,
            initComplete: function() {
                const wrapper = $(this.api().table().container());
                $('#payrollSearchControl').replaceWith(wrapper.find('.dataTables_filter'));
            },
            ajax: {
                url: "{{ route('pr.payroll.datatable') }}",
                data: function(d) {
                    d.payroll_month = $('#filter_payroll_month').val();
                    d.role = $('#roleFilter').val();
                    d.status = $('#statusFilter').val();
                }
            },
            columns: [{
                    data: 'staff_name',
                    name: 'emp.first_name'
                },
                {
                    data: 'units_formatted',
                    name: 'pr_payrolls.total_day_units',
                    className: 'text-center'
                },
                {
                    data: 'rate_formatted',
                    name: 'pr_payrolls.daily_rate',
                    className: 'text-end'
                },
                {
                    data: 'gross_formatted',
                    name: 'pr_payrolls.gross_amount',
                    className: 'text-end'
                },
                {
                    data: 'advance_formatted',
                    name: 'pr_payrolls.advance_deducted',
                    className: 'text-end'
                },
                {
                    data: 'net_formatted',
                    name: 'pr_payrolls.net_payable',
                    className: 'text-end'
                },
                {
                    data: 'status_badge',
                    name: 'pr_payrolls.status',
                    className: 'text-center'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                }
            ]
        });

        $('#filter_payroll_month').on('change', function() {
            if ($(this).val()) {
                document.getElementById('payrollMonthForm').requestSubmit();
            }
        });

        // Edge Filter Toggle
        $('#customFilterToggleBtn').on('click', function(e) {
            e.stopPropagation();
            const isOpen = $('#customFilterMenu').toggleClass('show').hasClass('show');
            $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
        });

        $('#customFilterMenu').on('click', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.card-edge-filter-wrap').length) {
                $('#customFilterMenu').removeClass('show');
                $('#customFilterToggleBtn').attr('aria-expanded', 'false');
            }
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                $('#customFilterMenu').removeClass('show');
                $('#customFilterToggleBtn').attr('aria-expanded', 'false');
            }
        });

        $('#roleFilter, #statusFilter').on('change', function() {
            syncFilterActiveState();
            payrollTable.ajax.reload();
        });

        $('#resetPayrollFiltersBtn').on('click', function(e) {
            e.stopPropagation();
            $('#roleFilter, #statusFilter').val('');
            syncFilterActiveState();
            payrollTable.ajax.reload();
        });

        syncFilterActiveState();

        // Generate / Sync Payroll for Selected Month
        $('#generatePayrollBtn').on('click', function() {
            const btn = $(this);
            const monthVal = $('#filter_payroll_month').val();
            btn.prop('disabled', true);

            $.ajax({
                url: "{{ route('pr.payroll.generate') }}",
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}",
                    payroll_month: monthVal
                },
                success: function(res) {
                    btn.prop('disabled', false);
                    if (res.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        window.location.reload();
                    } else if (typeof formValidation !== 'undefined') {
                        formValidation.formError(document.getElementById('payrollTable').closest('.card-soft'), res.message || 'Unable to generate payroll.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('payrollTable').closest('.card-soft'), xhr, 'Error generating payroll.');
                    }
                }
            });
        });

        // Recalculate Single Row
        $(document).on('click', '.recalculateBtn', function() {
            const btn = $(this);
            const id = btn.data('id');
            btn.prop('disabled', true);

            $.ajax({
                url: "{{ url('pr/payroll/recalculate') }}/" + id,
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    btn.prop('disabled', false);
                    if (res.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        window.location.reload();
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('payrollTable').closest('.card-soft'), xhr, 'Error recalculating payroll.');
                    }
                }
            });
        });

        // Open Pay Modal
        $(document).on('click', '.payPayrollBtn', function() {
            currentModalGross = parseFloat($(this).data('gross')) || 0;
            const cfVal = parseFloat($(this).data('cf')) || 0;
            $('#pay_payroll_id').val($(this).data('id'));
            $('#payStaffName').text($(this).data('name'));
            $('#payGrossDisplay').text('₹' + currentModalGross.toFixed(2));
            if (cfVal > 0) {
                $('#payCarryForwardDisplay').text('₹' + cfVal.toFixed(2));
                $('#payCarryForwardRow').attr('style', 'display: flex !important;');
            } else {
                $('#payCarryForwardDisplay').text('₹0.00');
                $('#payCarryForwardRow').attr('style', 'display: none !important;');
            }
            $('#pay_advance').val(parseFloat($(this).data('advance')) || 0);
            $('#pay_bonus').val(parseFloat($(this).data('bonus')) || 0);
            $('#pay_mode').val('Cash');
            $('#pay_remarks').val('');
            syncBankAccountField();
            recalcModalNet();
            $('#payPayrollModal').modal('show');
        });

        $('#pay_mode').on('change', syncBankAccountField);
        $('#pay_advance, #pay_bonus').on('keyup input change', recalcModalNet);

        // Submit Pay Form
        $('#payPayrollForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;
            const id = $('#pay_payroll_id').val();
            const btn = $('#confirmPayBtn');
            btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: "{{ url('pr/payroll/mark-paid') }}/" + id,
                type: 'POST',
                data: $(this).serialize(),
                success: function(res) {
                    btn.prop('disabled', false).text('Mark Paid');
                    $('#payPayrollModal').modal('hide');
                    if (res.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        window.location.reload();
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Mark Paid');
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(form, xhr, 'Error settling payroll.');
                    }
                }
            });
        });

        // Delete Pending Record
        $(document).on('click', '.deletePayrollBtn', function() {
            const btn = $(this);
            const id = btn.data('id');
            if (!confirm('Delete this pending payroll entry?')) return;
            btn.prop('disabled', true);

            $.ajax({
                url: "{{ url('pr/payroll/delete') }}/" + id,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    btn.prop('disabled', false);
                    if (res.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        window.location.reload();
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false);
                    if (typeof formValidation !== 'undefined') {
                        formValidation.requestError(document.getElementById('payrollTable').closest('.card-soft'), xhr, 'Error deleting payroll entry.');
                    }
                }
            });
        });
    });
</script>
@endsection