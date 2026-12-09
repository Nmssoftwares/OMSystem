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
                                    <div class="small text-muted">Purchases, returns &amp; completed repairs</div>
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
                                        <th class="ps-3">Date / Mode / Account</th>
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

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-bill-id">Against Specific Bill (Optional)</label>
                                <select name="asset_transaction_id" id="am-payment-bill-id" class="form-select">
                                    <option value="">General / Overall Vendor Balance</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-bank-account-id">Company Bank Account</label>
                                <select name="bank_account_id" id="am-payment-bank-account-id" class="form-select">
                                    <option value="" data-balance="">None (Cash / Outside Bank)</option>
                                    @foreach($bankAccounts ?? [] as $acc)
                                    @php
                                    $accNoStr = (string) $acc->account_number;
                                    $lastFour = strlen($accNoStr) > 4 ? substr($accNoStr, -4) : $accNoStr;
                                    @endphp
                                    <option value="{{ $acc->id }}"
                                        data-balance="{{ number_format((float) $acc->current_balance, 2, '.', '') }}"
                                        data-type="{{ $acc->account_type ?? '' }}">
                                        {{ $acc->bank_name }} ({{ $lastFour }}) — &#8377;{{ number_format((float) $acc->current_balance, 2) }}
                                    </option>
                                    @endforeach
                                </select>
                                <div class="small text-muted mt-1" id="am-payment-bank-balance-hint">
                                    Select a bank account to debit balance &amp; record bank transaction.
                                </div>
                            </div>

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
                                    @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-sm-6">
                                <label class="form-label small fw-semibold mb-1" for="am-payment-ref">Transaction / Reference No.</label>
                                <input type="text" name="reference_no" id="am-payment-ref" class="form-control" maxlength="120" placeholder="UTR / UPI Ref / Cheque No.">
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