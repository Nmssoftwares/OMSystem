<div class="modal fade" id="am-add-asset-modal" tabindex="-1" aria-labelledby="am-add-asset-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="am-add-asset-form" novalidate>
            @csrf
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-tools fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="am-add-asset-modal-title">Add Asset / Machine</h5>
                     <small class="text-muted">Register a new asset or machine with optional purchase &amp; payment details.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="asset_name" id="am-add-asset-name" maxlength="150" placeholder=" " required>
                        <label class="form-label-joint" for="am-add-asset-name">Asset / Machine Name*</label>
                     </div>
                  </div>
                  <div class="col-md-3">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="asset_code" id="am-add-asset-code" maxlength="60" placeholder=" ">
                        <label class="form-label-joint" for="am-add-asset-code">Asset Code (e.g. GRN-01)</label>
                     </div>
                  </div>
                  <div class="col-md-3">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="category" id="am-add-category" maxlength="80" placeholder=" ">
                        <label class="form-label-joint" for="am-add-category">Category (e.g. Drill)</label>
                     </div>
                  </div>

                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input class="form-control" name="serial_number" id="am-add-serial-number" maxlength="100" placeholder=" ">
                        <label for="am-add-serial-number" class="form-label-joint">Serial Number (optional, 1 unit only)</label>
                     </div>
                     <small class="text-muted d-block mt-1">Serialized machine = 1 unit. Leave blank for multiple units.</small>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="vendor_id" id="am-add-vendor-id">
                           <option value="" selected>None / Third Party / Opening Stock</option>
                           @foreach($purchaseVendors ?? [] as $vendor)
                           <option value="{{ $vendor->id }}">
                              {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                           </option>
                           @endforeach
                        </select>
                        <label for="am-add-vendor-id" class="form-label-joint">Source Vendor (Optional)</label>
                     </div>
                     <small class="text-muted d-block mt-1">Leave blank for local / third-party purchase; payment can still be recorded.</small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" min="1" max="100000" step="1" class="form-control" name="total_qty" id="am-add-total-qty" value="1" placeholder=" " required>
                        <label class="form-label-joint" for="am-add-total-qty">Initial Quantity*</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="purchase_cost" id="am-add-purchase-cost" placeholder=" " required>
                        <label class="form-label-joint" for="am-add-purchase-cost">Unit Purchase Cost (&#8377;)*</label>
                     </div>
                     <div class="small fw-semibold text-primary mt-1" id="am-add-total-amount-preview">
                        Total Amount: &#8377;0.00
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="invoice_number" id="am-add-invoice-number" maxlength="100" placeholder=" ">
                        <label for="am-add-invoice-number" class="form-label-joint">Invoice / Bill No. (Optional)</label>
                     </div>
                  </div>

                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="condition_status" id="am-add-condition-status" required>
                           @foreach($conditionLabels ?? [] as $key => $label)
                           <option value="{{ $key }}">{{ $label }}</option>
                           @endforeach
                        </select>
                        <label class="form-label-joint" for="am-add-condition-status">Condition*</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="status" id="am-add-status" required>
                           <option value="1" selected>Active</option>
                           <option value="0">Inactive</option>
                        </select>
                        <label class="form-label-joint" for="am-add-status">Status*</label>
                     </div>
                  </div>

                  <!-- Optional Initial Vendor / Party Payment Details -->
                  <div class="col-12">
                     <div class="p-3 rounded-3 border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                           <span class="small fw-bold text-uppercase text-muted">
                              <i class="bi bi-cash-coin me-1 text-success" aria-hidden="true"></i>Initial Payment Details (Optional)
                           </span>
                           <span class="small text-muted" id="am-add-payment-bank-hint"></span>
                        </div>
                        <div class="row g-3">
                           <div class="d-flex justify-content-start mb-1">
                              <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-add-pay-full-btn">
                                 Pay Full
                              </button>
                           </div>
                           <div class="col-md-4">
                              <div class="input-floating-wrap">
                                 <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="paid_amount" id="am-add-paid-amount" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-paid-amount">Paid Amount (&#8377;)</label>
                              </div>
                              <div class="small mt-1" id="am-add-payment-status-hint"></div>
                           </div>
                           <div class="col-md-4">
                              <div class="input-floating-wrap">
                                 <select class="form-select" name="payment_mode" id="am-add-payment-mode">
                                    @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                    @endforeach
                                 </select>
                                 <label class="form-label-joint" for="am-add-payment-mode">Payment Mode</label>
                              </div>
                           </div>
                           <div class="col-md-4">
                              <div class="input-floating-wrap">
                                 <select class="form-select" name="bank_account_id" id="am-add-bank-account-id">
                                    <option value="" data-balance="">Select Account</option>
                                 </select>
                                 <label class="form-label-joint" for="am-add-bank-account-id">Company / Cash Account</label>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="input-floating-wrap">
                                 <input type="text" class="form-control" name="payment_reference_no" id="am-add-payment-ref" maxlength="120" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-payment-ref">Transaction / Reference No.</label>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="input-floating-wrap">
                                 <input type="text" class="form-control" name="payment_notes" id="am-add-payment-notes" maxlength="500" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-payment-notes">Payment Remarks</label>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>

                  <div class="col-12">
                     <div class="input-floating-wrap">
                        <textarea class="form-control" name="notes" id="am-add-notes" maxlength="1000" rows="2" placeholder=" "></textarea>
                        <label class="form-label-joint" for="am-add-notes">Notes / Remarks</label>
                     </div>
                  </div>
               </div>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn btn-primary" id="am-save-asset-btn">Save Asset</button>
            </div>
         </form>
      </div>
   </div>
</div>

@push('scripts')
<script>
   jQuery(function($) {
      const page = window.AmAssetsPage;
      if (!page) return;

      let currentAddTotalAmount = 0;

      function syncAddTotalAmount() {
         const qty = Math.max(0, Number($('#am-add-total-qty').val() || 0));
         const cost = Math.max(0, Number($('#am-add-purchase-cost').val() || 0));
         currentAddTotalAmount = Math.round(qty * cost * 100) / 100;

         $('#am-add-total-amount-preview').html('Total Amount: <strong>&#8377;' + page.formatInr(currentAddTotalAmount) + '</strong>');
         $('#am-add-pay-full-btn').toggleClass('d-none', currentAddTotalAmount <= 0);
         page.syncPaymentStatusHint($('#am-add-paid-amount'), $('#am-add-payment-status-hint'), currentAddTotalAmount);
      }

      function syncSerializedInitialQty() {
         const hasSerial = $.trim($('#am-add-serial-number').val()) !== '';
         const qtyInput = $('#am-add-total-qty');

         if (hasSerial) {
            qtyInput.val(1).prop('readOnly', true);
         } else {
            qtyInput.prop('readOnly', false);
         }
         syncAddTotalAmount();
      }

      $('#am-add-total-qty, #am-add-purchase-cost').on('input change', syncAddTotalAmount);
      $('#am-add-paid-amount').on('input change', function() {
         page.syncPaymentStatusHint($(this), $('#am-add-payment-status-hint'), currentAddTotalAmount);
      });
      $('#am-add-bank-account-id').on('change', function() {
         page.syncBankHint($(this), $('#am-add-payment-bank-hint'));
      });
      $('#am-add-payment-mode').on('change', function() {
         page.populateAccountDropdown($('#am-add-bank-account-id'), $(this), $('#am-add-payment-bank-hint'), null, true);
      });
      $('#am-add-pay-full-btn').on('click', function() {
         if (currentAddTotalAmount > 0) {
            $('#am-add-paid-amount').val(currentAddTotalAmount.toFixed(2)).trigger('change').focus();
         }
      });
      $('#am-add-serial-number').on('input change', syncSerializedInitialQty);

      $('#am-add-asset-modal').on('shown.bs.modal', function() {
         if (!$('#am-add-total-qty').val()) {
            $('#am-add-total-qty').val(1);
         }
         syncSerializedInitialQty();
         syncAddTotalAmount();
         page.populateAccountDropdown($('#am-add-bank-account-id'), $('#am-add-payment-mode'), $('#am-add-payment-bank-hint'), $('#am-add-bank-account-id').val() || null, true);
      });

      $('#am-add-asset-modal').on('hidden.bs.modal', function() {
         $('#am-add-total-qty').prop('readOnly', false);
      });

      page.populateAccountDropdown($('#am-add-bank-account-id'), $('#am-add-payment-mode'), $('#am-add-payment-bank-hint'), null, true);

      $('#am-add-asset-form').on('submit', function(event) {
         event.preventDefault();
         if (typeof formValidation !== 'undefined' && !formValidation.validate(this)) return;

         const paidAmt = Math.max(0, Number($('#am-add-paid-amount').val() || 0));
         const usedAccId = Number($('#am-add-bank-account-id').val() || 0);
         const actionButton = $('#am-save-asset-btn');
         actionButton.prop('disabled', true).text('Saving...');

         $.ajax({
            url: page.routes.store,
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               actionButton.prop('disabled', false).text('Save Asset');

               if (paidAmt > 0 && usedAccId > 0) {
                  page.deductAccountBalance(usedAccId, paidAmt);
               }

               $('#am-add-asset-modal').modal('hide');
               $('#am-add-asset-form')[0].reset();
               $('#am-add-total-qty').val(1).prop('readOnly', false);
               syncAddTotalAmount();
               page.refreshAllAccountDropdowns();
               if (typeof showAlert === 'function') showAlert('success', response.message);
               page.reloadTable();
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Save Asset');
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(document.getElementById('am-add-asset-form'), xhr, 'Error saving asset.');
               }
            }
         });
      });
   });
</script>
@endpush