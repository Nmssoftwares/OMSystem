@extends('pr.layouts.app')

@section('content')
<section class="section">
    <!-- Top Controls & Summary -->
    <div class="row g-3 mb-3">
        <div class="col-12">
            <div class="card-soft p-3 bg-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius: 12px;">
                <form method="GET" action="{{ route('pr.payroll.index') }}" id="payrollMonthForm" class="d-flex align-items-center gap-2">
                    <label class="small fw-semibold text-muted mb-0">Month:</label>
                    <input
                        type="month"
                        name="month"
                        id="filter_payroll_month"
                        class="form-control form-control-sm no-type-date"
                        value="{{ $selectedMonth }}"
                        max="{{ $maxMonth }}">
                </form>

                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-sm px-3" id="generatePayrollBtn" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                        <i class="bi bi-calculator me-1"></i> Generate / Sync ({{ $monthLabel }})
                    </button>
                    <a href="{{ route('pr.payroll.export.excel', ['month' => $selectedMonth]) }}" class="btn btn-sm btn-outline-success px-3" style="border-radius: 6px; font-weight: 600;">
                        <i class="bi bi-file-earmark-excel me-1"></i> Excel
                    </a>
                    <a href="{{ route('pr.payroll.export.pdf', ['month' => $selectedMonth]) }}" class="btn btn-sm btn-outline-danger px-3" style="border-radius: 6px; font-weight: 600;">
                        <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Strip -->
    <div class="row g-3 mb-3">
        <div class="col-md-3 col-6">
            <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
                <small class="text-muted text-uppercase fw-bold d-block">Gross Wage</small>
                <h5 class="fw-bold text-dark mb-0">&#8377;{{ number_format((float) ($summary->total_gross ?? 0), 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
                <small class="text-muted text-uppercase fw-bold d-block">Advance Deducted</small>
                <h5 class="fw-bold text-danger mb-0">&#8377;{{ number_format((float) ($summary->total_advance ?? 0), 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
                <small class="text-muted text-uppercase fw-bold d-block">Paid Amount</small>
                <h5 class="fw-bold text-success mb-0">&#8377;{{ number_format((float) ($summary->paid_amount ?? 0), 2) }}</h5>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
                <small class="text-muted text-uppercase fw-bold d-block">Pending Payable</small>
                <h5 class="fw-bold text-warning mb-0">&#8377;{{ number_format((float) ($summary->pending_amount ?? 0), 2) }}</h5>
            </div>
        </div>
    </div>

    <!-- Payroll DataTable Card -->
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <!-- Card Edge Filter -->
                <div class="card-edge-filter-wrap">
                    <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Payroll">
                        <i class="bi bi-funnel-fill fs-5"></i>
                    </button>
                    <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 250px;">
                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Role:</label>
                        <select class="form-select form-select-sm mb-2" id="roleFilter">
                            <option value="">All Roles</option>
                            <option value="2">Admin</option>
                            <option value="3">Worker / Employee</option>
                        </select>

                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Status:</label>
                        <select class="form-select form-select-sm" id="statusFilter">
                            <option value="">All Statuses</option>
                            <option value="0">Pending</option>
                            <option value="1">Paid</option>
                        </select>
                    </div>
                </div>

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
<div class="modal fade" id="payPayrollModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px;">
            <form id="payPayrollForm">
                @csrf
                <input type="hidden" id="pay_payroll_id">
                <div class="modal-header bg-light">
                    <div>
                        <h5 class="modal-title fw-bold text-dark fs-6 mb-0">Settle &amp; Mark Paid</h5>
                        <small class="text-muted" id="payStaffName"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-between small mb-2 p-2 bg-light rounded">
                        <span>Gross Wage:</span>
                        <strong id="payGrossDisplay">&#8377;0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between small mb-3 p-2 bg-warning-subtle rounded" id="payCarryForwardRow" style="display: none !important;">
                        <span class="text-dark fw-semibold">Carried Forward (Baki / Jama):</span>
                        <strong class="text-danger" id="payCarryForwardDisplay">&#8377;0.00</strong>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Advance Deducted (&#8377;)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="pay_advance" name="advance_deducted" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Bonus / Allowance (&#8377;)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="pay_bonus" name="bonus_amount" value="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Payment Mode*</label>
                            <select class="form-select form-select-sm" id="pay_mode" name="payment_mode" required>
                                @foreach($paymentModes ?? ['Cash', 'Bank Transfer', 'UPI', 'Cheque'] as $mode)
                                <option value="{{ $mode }}">{{ $mode }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Paid Date*</label>
                            <input type="date" class="form-control form-control-sm" id="pay_date" name="paid_date" value="{{ now()->toDateString() }}" required>
                        </div>
                        <div class="col-12" id="payCashGallaWrap">
                            <div class="small text-muted bg-light border rounded px-2 py-1">
                                Cash in Hand (Galla): <strong class="text-success">&#8377;{{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</strong>
                            </div>
                        </div>
                        <div class="col-12" id="payBankAccountWrap" style="display: none;">
                            <label class="form-label small fw-semibold">Company Bank Account*</label>
                            <select class="form-select form-select-sm" id="pay_bank_account_id" name="bank_account_id">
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
                            <input type="text" class="form-control form-control-sm" id="pay_remarks" name="remarks" placeholder="Optional note / voucher ref">
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                        <span class="fw-semibold text-dark">Net Payable:</span>
                        <h5 class="fw-bold text-success mb-0" id="payNetDisplay">&#8377;0.00</h5>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success btn-sm px-4" id="confirmPayBtn">Mark Paid</button>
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
        function syncFilterActiveState() {
            const hasFilter = ($('#roleFilter').val() !== '' && $('#roleFilter').val() !== null) ||
                ($('#statusFilter').val() !== '' && $('#statusFilter').val() !== null);
            $('#customFilterToggleBtn').toggleClass('active', hasFilter);
        }

        function syncBankAccountField() {
            const mode = $('#pay_mode').val();
            const needsBank = ['Bank Transfer', 'UPI', 'Cheque'].includes(mode);
            $('#payBankAccountWrap').toggle(needsBank);
            $('#payCashGallaWrap').toggle(!needsBank);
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
            $('#customFilterMenu').toggleClass('show');
        });

        $('#customFilterMenu').on('click', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', function() {
            $('#customFilterMenu').removeClass('show');
        });

        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                $('#customFilterMenu').removeClass('show');
            }
        });

        $('#roleFilter, #statusFilter').on('change', function() {
            syncFilterActiveState();
            payrollTable.ajax.reload();
        });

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
                    } else {
                        formValidation.formError(document.getElementById('payrollTable').closest('.card-soft'), res.message || 'Unable to generate payroll.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false);
                    formValidation.requestError(document.getElementById('payrollTable').closest('.card-soft'), xhr, 'Error generating payroll.');
                }
            });
        });

        // Recalculate Single Row
        $(document).on('click', '.recalculateBtn', function() {
            const id = $(this).data('id');
            $.ajax({
                url: "{{ url('pr/payroll/recalculate') }}/" + id,
                type: 'POST',
                data: {
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    if (res.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        window.location.reload();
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
            if (!formValidation.validate(form)) return;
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
                    formValidation.requestError(form, xhr, 'Error settling payroll.');
                }
            });
        });

        // Delete Pending Record
        $(document).on('click', '.deletePayrollBtn', function() {
            const id = $(this).data('id');
            if (!confirm('Delete this pending payroll entry?')) return;

            $.ajax({
                url: "{{ url('pr/payroll/delete') }}/" + id,
                type: 'POST',
                data: {
                    _method: 'DELETE',
                    _token: "{{ csrf_token() }}"
                },
                success: function(res) {
                    if (res.status === 'success') {
                        if (typeof showAlert === 'function') showAlert('success', res.message);
                        window.location.reload();
                    }
                }
            });
        });
    });
</script>
@endsection