<!-- 1. Main Vendor Ledger Summary Modal -->
<div class="modal fade" id="am-vendor-ledger-modal" tabindex="-1" aria-labelledby="am-vendor-ledger-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary bg-opacity-10 text-primary" style="width: 38px; height: 38px;">
                        <i class="bi bi-journal-text fs-5" aria-hidden="true"></i>
                    </span>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="am-vendor-ledger-modal-title">
                            Vendor Ledger — <span id="am-khata-vendor-name">Vendor</span>
                        </h5>
                        <div class="small text-muted" id="am-khata-vendor-meta"></div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
                <!-- Internal Switch Tabs (No Second Modal) -->
                <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 border mb-4 gap-1" id="am-ledger-inner-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-semibold py-2" id="am-tab-overview-btn" data-bs-toggle="pill" data-bs-target="#am-pane-overview" type="button" role="tab">
                            <i class="bi bi-pie-chart me-1" aria-hidden="true"></i>Overview
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold py-2" id="am-tab-bills-btn" data-bs-toggle="pill" data-bs-target="#am-pane-bills" type="button" role="tab">
                            <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Bills (<span id="am-bills-count-badge">0</span>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold py-2" id="am-tab-payments-btn" data-bs-toggle="pill" data-bs-target="#am-pane-payments" type="button" role="tab">
                            <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Payments (<span id="am-payments-count-badge">0</span>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-semibold py-2" id="am-tab-add-payment-btn" data-bs-toggle="pill" data-bs-target="#am-pane-add-payment" type="button" role="tab">
                            <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Record Payment
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <!-- 1. Overview Tab -->
                    <div class="tab-pane fade show active" id="am-pane-overview" role="tabpanel">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="p-3 rounded-3 border bg-light h-100">
                                    <div class="small fw-semibold text-muted text-uppercase mb-1">Total Billed</div>
                                    <div class="fs-4 fw-bold text-dark" id="am-khata-total-billed">&#8377;0.00</div>
                                    <div class="small text-muted">Purchases &amp; completed repairs</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="p-3 rounded-3 border border-success-subtle bg-success-subtle bg-opacity-25 h-100">
                                    <div class="small fw-semibold text-success text-uppercase mb-1">Total Paid</div>
                                    <div class="fs-4 fw-bold text-success" id="am-khata-total-paid">&#8377;0.00</div>
                                    <div class="small text-muted">Payments recorded to date</div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="p-3 rounded-3 border border-danger-subtle bg-danger-subtle bg-opacity-10 h-100">
                                    <div class="small fw-semibold text-danger text-uppercase mb-1">Balance Due</div>
                                    <div class="fs-4 fw-bold text-danger" id="am-khata-balance-due">&#8377;0.00</div>
                                    <div class="small text-muted">Pending / credit balance</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Bills Tab -->
                    <div class="tab-pane fade" id="am-pane-bills" role="tabpanel">
                        <div class="table-responsive border rounded-3" style="max-height: 320px;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="ps-3">Date / Type</th>
                                        <th>Invoice / Asset</th>
                                        <th class="text-end pe-3">Bill Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="am-khata-bills-tbody">
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">No bills recorded.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 3. Payments Tab -->
                    <div class="tab-pane fade" id="am-pane-payments" role="tabpanel">
                        <div class="table-responsive border rounded-3" style="max-height: 320px;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th class="ps-3">Date / Mode</th>
                                        <th>Ref / Notes</th>
                                        <th class="text-end pe-3">Paid Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="am-khata-payments-tbody">
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">No payments recorded.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 4. Record Payment Tab -->
                    <div class="tab-pane fade" id="am-pane-add-payment" role="tabpanel">
                        <form id="am-vendor-payment-form" method="POST" class="row g-3" novalidate>
                            @csrf
                            <input type="hidden" name="vendor_id" id="am-khata-vendor-id">

                            <div class="col-sm-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label small fw-semibold mb-0" for="am-payment-amount">Amount (&#8377;)*</label>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-fill-full-due-btn">
                                        Fill Due
                                    </button>
                                </div>
                                <input type="number" name="amount" id="am-payment-amount" class="form-control" min="0.01" max="999999999.99" step="0.01" placeholder="e.g. 700.00" required>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-date">Payment Date*</label>
                                <input type="date" name="payment_date" id="am-payment-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-mode">Payment Mode*</label>
                                <select name="payment_mode" id="am-payment-mode" class="form-select" required>
                                    @foreach(\App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-ref">Reference No.</label>
                                <input type="text" name="reference_no" id="am-payment-ref" class="form-control" maxlength="120" placeholder="UPI / Cheque / Ref">
                            </div>

                            <div class="col-12">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-notes">Notes / Remarks</label>
                                <input type="text" name="notes" id="am-payment-notes" class="form-control" maxlength="500" placeholder="Optional note (e.g. Partial settlement against bill)">
                            </div>

                            <div class="col-12 d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary fw-semibold" id="am-save-payment-btn">
                                    <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Payment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Separate Record Payment Modal -->
<div class="modal fade" id="am-record-payment-modal" tabindex="-1" aria-labelledby="am-record-payment-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="am-vendor-payment-form" method="POST" novalidate>
                @csrf
                <input type="hidden" name="vendor_id" id="am-khata-vendor-id">

                <div class="modal-header bg-light border-bottom py-3">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="am-record-payment-modal-title">
                            <i class="bi bi-cash-coin text-primary me-1" aria-hidden="true"></i>Record Payment
                        </h5>
                        <small class="text-muted" id="am-payment-modal-vendor-sub"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0" for="am-payment-amount">Amount (&#8377;)*</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-fill-full-due-btn">
                                    Fill Due
                                </button>
                            </div>
                            <input type="number" name="amount" id="am-payment-amount" class="form-control" min="0.01" max="999999999.99" step="0.01" placeholder="e.g. 700.00" required>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="am-payment-date">Payment Date*</label>
                            <input type="date" name="payment_date" id="am-payment-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="am-payment-mode">Payment Mode*</label>
                            <select name="payment_mode" id="am-payment-mode" class="form-select" required>
                                @foreach(\App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label small fw-semibold mb-1" for="am-payment-ref">Reference No.</label>
                            <input type="text" name="reference_no" id="am-payment-ref" class="form-control" maxlength="120" placeholder="UPI / Cheque / Ref">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold mb-1" for="am-payment-notes">Notes / Remarks</label>
                            <input type="text" name="notes" id="am-payment-notes" class="form-control" maxlength="500" placeholder="Optional note (e.g. Partial settlement against bill)">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light py-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-semibold text-nowrap" id="am-save-payment-btn">
                        <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Separate Bills Modal -->
<div class="modal fade" id="am-vendor-bills-modal" tabindex="-1" aria-labelledby="am-vendor-bills-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold mb-0" id="am-vendor-bills-modal-title">
                    <i class="bi bi-file-earmark-text text-dark me-1" aria-hidden="true"></i>Bills — <span class="am-detail-vendor-name">Vendor</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3">Date / Type</th>
                                <th>Invoice / Asset</th>
                                <th class="text-end pe-3">Bill Amount</th>
                            </tr>
                        </thead>
                        <tbody id="am-khata-bills-tbody">
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No bills recorded.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 4. Separate Payment History Modal -->
<div class="modal fade" id="am-vendor-payments-modal" tabindex="-1" aria-labelledby="am-vendor-payments-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <h5 class="modal-title fw-bold mb-0" id="am-vendor-payments-modal-title">
                    <i class="bi bi-clock-history text-success me-1" aria-hidden="true"></i>Payment History — <span class="am-detail-vendor-name">Vendor</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th class="ps-3">Date / Mode</th>
                                <th>Ref / Notes</th>
                                <th class="text-end pe-3">Paid Amount</th>
                            </tr>
                        </thead>
                        <tbody id="am-khata-payments-tbody">
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No payments recorded.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>