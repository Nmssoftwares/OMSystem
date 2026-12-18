<div class="modal fade" id="am-add-stock-modal" tabindex="-1" aria-labelledby="am-add-stock-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form id="am-add-stock-form" novalidate>
                @csrf
                <input type="hidden" id="am-stock-asset-id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-plus-circle fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="am-add-stock-modal-title">Add Stock Units</h5>
                            <small class="text-muted" id="am-stock-asset-name">Asset</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" min="1" max="100000" step="1" class="form-control" name="add_qty" id="am-add-stock-qty" value="1" placeholder=" " required>
                                <label class="form-label-joint" for="am-add-stock-qty">Quantity to Add*</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="unit_cost" id="am-add-stock-cost" placeholder=" ">
                                <label class="form-label-joint" for="am-add-stock-cost">Unit Cost (&#8377;)</label>
                            </div>
                            <div class="small fw-semibold text-primary mt-1" id="am-add-stock-total-preview">
                                Total Amount: &#8377;0.00
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="invoice_number" id="am-add-stock-invoice" maxlength="100" placeholder=" ">
                                <label for="am-add-stock-invoice" class="form-label-joint">Invoice / Bill No.</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <select class="form-select" name="vendor_id" id="am-add-stock-vendor-id">
                                    <option value="" selected>None / Third Party / Manual Stock In</option>
                                    @foreach($purchaseVendors ?? [] as $vendor)
                                    <option value="{{ $vendor->id }}">
                                        {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint" for="am-add-stock-vendor-id">Vendor (Optional)</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" name="notes" id="am-add-stock-notes" maxlength="255" placeholder=" ">
                                <label class="form-label-joint" for="am-add-stock-notes">Notes</label>
                            </div>
                        </div>

                        <!-- Optional Stock Payment Details -->
                        <div class="col-12">
                            <div class="p-3 rounded-3 border bg-light">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <span class="small fw-bold text-uppercase text-muted">
                                        <i class="bi bi-cash-coin me-1 text-success" aria-hidden="true"></i>Payment Details (Optional)
                                    </span>
                                    <span class="small text-muted" id="am-stock-payment-bank-hint"></span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-4">
                                        <div class="d-flex justify-content-end mb-1">
                                            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-stock-pay-full-btn">
                                                Pay Full
                                            </button>
                                        </div>
                                        <div class="input-floating-wrap">
                                            <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="paid_amount" id="am-add-stock-paid-amount" placeholder=" ">
                                            <label class="form-label-joint" for="am-add-stock-paid-amount">Paid Amount (&#8377;)</label>
                                        </div>
                                        <div class="small mt-1" id="am-stock-payment-status-hint"></div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
                                        <div class="input-floating-wrap">
                                            <select class="form-select" name="payment_mode" id="am-add-stock-payment-mode">
                                                @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                                <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                                @endforeach
                                            </select>
                                            <label class="form-label-joint" for="am-add-stock-payment-mode">Payment Mode</label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
                                        <div class="input-floating-wrap">
                                            <select class="form-select" name="bank_account_id" id="am-add-stock-bank-account-id">
                                                <option value="" data-balance="">Select Account</option>
                                            </select>
                                            <label class="form-label-joint" for="am-add-stock-bank-account-id">Company / Cash Account</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-floating-wrap">
                                            <input type="text" class="form-control" name="payment_reference_no" id="am-add-stock-payment-ref" maxlength="120" placeholder=" ">
                                            <label class="form-label-joint" for="am-add-stock-payment-ref">Transaction / Reference No.</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-floating-wrap">
                                            <input type="text" class="form-control" name="payment_notes" id="am-add-stock-payment-notes" maxlength="500" placeholder=" ">
                                            <label class="form-label-joint" for="am-add-stock-payment-notes">Payment Remarks</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="am-confirm-add-stock-btn">Add Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>