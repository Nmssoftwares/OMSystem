<div class="modal fade" id="am-vendor-ledger-modal" tabindex="-1" aria-labelledby="am-vendor-ledger-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="am-vendor-ledger-modal-title">
                        <i class="bi bi-journal-text text-primary me-1" aria-hidden="true"></i>
                        Vendor Ledger — <span id="am-khata-vendor-name">Vendor</span>
                    </h5>
                    <small class="text-muted" id="am-khata-vendor-meta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <!-- Summary Strip: Billed / Paid / Due -->
                <div class="row g-3 mb-3 text-center">
                    <div class="col-md-4">
                        <div class="p-3 rounded border bg-light">
                            <div class="small text-muted">Total Billed</div>
                            <div class="fs-5 fw-bold text-dark" id="am-khata-total-billed">&#8377;0.00</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded border bg-success-subtle bg-opacity-25">
                            <div class="small text-muted">Total Paid</div>
                            <div class="fs-5 fw-bold text-success" id="am-khata-total-paid">&#8377;0.00</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded border bg-warning-subtle bg-opacity-25">
                            <div class="small text-muted">Balance Due</div>
                            <div class="fs-5 fw-bold text-danger" id="am-khata-balance-due">&#8377;0.00</div>
                        </div>
                    </div>
                </div>

                <!-- Add Payment Form -->
                <div class="card border mb-3">
                    <div class="card-header bg-light fw-semibold small">Record Payment</div>
                    <div class="card-body">
                        <form id="am-vendor-payment-form" method="POST" class="row g-3" novalidate>
                            @csrf
                            <input type="hidden" name="vendor_id" id="am-khata-vendor-id">

                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold" for="am-payment-amount">Amount (&#8377;)*</label>
                                <input type="number" name="amount" id="am-payment-amount" class="form-control" min="0.01" max="999999999.99" step="0.01" placeholder="0.00" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold" for="am-payment-date">Payment Date*</label>
                                <input type="date" name="payment_date" id="am-payment-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold" for="am-payment-mode">Payment Mode*</label>
                                <select name="payment_mode" id="am-payment-mode" class="form-select" required>
                                    @foreach(\App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label small fw-semibold" for="am-payment-ref">Reference No.</label>
                                <input type="text" name="reference_no" id="am-payment-ref" class="form-control" maxlength="120" placeholder="UPI / Cheque / Ref">
                            </div>
                            <div class="col-md-9">
                                <label class="form-label small fw-semibold" for="am-payment-notes">Notes</label>
                                <input type="text" name="notes" id="am-payment-notes" class="form-control" maxlength="500" placeholder="Optional payment remark">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100" id="am-save-payment-btn">
                                    <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Save Payment
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Bills & Payments Tables -->
                <div class="row g-3">
                    <div class="col-lg-6">
                        <h6 class="fw-bold mb-2">Bills (Purchases &amp; Repairs)</h6>
                        <div class="table-responsive border rounded" style="max-height: 260px;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date / Type</th>
                                        <th>Invoice / Asset</th>
                                        <th class="text-end">Amount</th>
                                    </tr>
                                </thead>
                                <tbody id="am-khata-bills-tbody">
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No bills recorded.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <h6 class="fw-bold mb-2">Payment History</h6>
                        <div class="table-responsive border rounded" style="max-height: 260px;">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date / Mode</th>
                                        <th>Ref / Notes</th>
                                        <th class="text-end">Paid</th>
                                    </tr>
                                </thead>
                                <tbody id="am-khata-payments-tbody">
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-3">No payments recorded.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>