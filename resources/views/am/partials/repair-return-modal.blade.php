<div class="modal fade"
   id="am-repair-return-modal"
   tabindex="-1"
   aria-labelledby="am-repair-return-modal-title"
   aria-hidden="true"
   data-default-date="{{ today()->toDateString() }}"
   data-lifecycle-url-template="{{ route('am.assets.lifecycle.data', ['id' => '__id__']) }}">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="am-repair-return-form" method="POST" novalidate>
            @csrf
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-wrench-adjustable-circle fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="am-repair-return-modal-title">Receive Repair Return</h5>
                     <small class="text-muted" id="am-rr-asset-info"></small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-12">
                     <div class="input-floating-wrap">
                        <select class="form-select" id="am-rr-repair-select" required></select>
                        <label class="form-label-joint" for="am-rr-repair-select">Pending Vendor Repair*</label>
                     </div>
                     <small class="text-muted d-block mt-1" id="am-rr-repair-detail"></small>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="date" name="closed_on" id="am-rr-closed-on" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                        <label class="form-label-joint" for="am-rr-closed-on">Return Date*</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="number" name="repair_cost" id="am-rr-repair-cost" class="form-control" min="0" step="0.01" value="0" placeholder=" " required>
                        <label class="form-label-joint" for="am-rr-repair-cost">Repair Cost (&#8377;)*</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="text" name="invoice_number" id="am-rr-invoice" class="form-control" maxlength="100" placeholder=" ">
                        <label class="form-label-joint" for="am-rr-invoice">Invoice Number</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select name="result" id="am-rr-result" class="form-select" required>
                           <option value="available_qty" selected>Repaired — Move to Available</option>
                           <option value="damaged_qty">Not Repaired — Move to Damaged</option>
                        </select>
                        <label class="form-label-joint" for="am-rr-result">Result After Repair*</label>
                     </div>
                  </div>
                  <div class="col-12">
                     <div class="input-floating-wrap">
                        <input type="text" name="completion_notes" id="am-rr-notes" class="form-control" maxlength="1000" placeholder=" ">
                        <label class="form-label-joint" for="am-rr-notes">Service Notes</label>
                     </div>
                  </div>

                  <!-- Optional Payment Section (Auto-shown only when Repair Cost > 0) -->
                  <div class="col-12 d-none" id="am-rr-payment-section">
                     <div class="p-3 rounded-3 border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                           <span class="small fw-bold text-uppercase text-muted">
                              <i class="bi bi-cash-coin me-1 text-success" aria-hidden="true"></i>Repair Payment (Optional)
                           </span>
                           <span class="small text-muted" id="am-rr-payment-bank-hint"></span>
                        </div>
                        <div class="row g-3">
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1">
                                 <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-rr-pay-full-btn">
                                    Pay Full
                                 </button>
                              </div>
                              <div class="input-floating-wrap">
                                 <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="paid_amount" id="am-rr-paid-amount" placeholder=" ">
                                 <label class="form-label-joint" for="am-rr-paid-amount">Paid Amount (&#8377;)</label>
                              </div>
                              <div class="small mt-1" id="am-rr-payment-status-hint"></div>
                           </div>
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
                              <div class="input-floating-wrap">
                                 <select class="form-select" name="payment_mode" id="am-rr-payment-mode">
                                    @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                    @endforeach
                                 </select>
                                 <label class="form-label-joint" for="am-rr-payment-mode">Payment Mode</label>
                              </div>
                           </div>
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
                              <div class="input-floating-wrap">
                                 <select class="form-select" name="bank_account_id" id="am-rr-bank-account-id">
                                    <option value="" data-balance="">Select Account</option>
                                 </select>
                                 <label class="form-label-joint" for="am-rr-bank-account-id">Company / Cash Account</label>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="input-floating-wrap">
                                 <input type="text" class="form-control" name="payment_reference_no" id="am-rr-payment-ref" maxlength="120" placeholder=" ">
                                 <label class="form-label-joint" for="am-rr-payment-ref">Transaction / Reference No.</label>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="input-floating-wrap">
                                 <input type="text" class="form-control" name="payment_notes" id="am-rr-payment-notes" maxlength="500" placeholder=" ">
                                 <label class="form-label-joint" for="am-rr-payment-notes">Payment Remarks</label>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>

            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn btn-primary" id="am-rr-submit-btn">Save Return</button>
            </div>
         </form>
      </div>
   </div>
</div>

@push('scripts')
<script>
   jQuery(function($) {
      const page = window.AmAssetsPage;
      const modalEl = document.getElementById('am-repair-return-modal');
      const defaultReturnDate = modalEl ? (modalEl.getAttribute('data-default-date') || '') : '';
      const lifecycleDataUrlTemplate = modalEl ? (modalEl.getAttribute('data-lifecycle-url-template') || '') : '';
      let currentRepairAssetId = null;
      let openRepairsList = [];

      function syncRepairPaymentSection() {
         const cost = Math.max(0, Number($('#am-rr-repair-cost').val() || 0));
         const showPayment = cost > 0;
         $('#am-rr-payment-section').toggleClass('d-none', !showPayment);
         $('#am-rr-pay-full-btn').toggleClass('d-none', !showPayment);

         if (!showPayment) {
            $('#am-rr-paid-amount').val('');
            $('#am-rr-payment-status-hint').text('');
            return;
         }

         if (page && typeof page.syncPaymentStatusHint === 'function') {
            page.syncPaymentStatusHint($('#am-rr-paid-amount'), $('#am-rr-payment-status-hint'), cost);
         }
      }

      function syncSelectedRepair() {
         const idx = Number($('#am-rr-repair-select').val() || 0);
         const repair = openRepairsList[idx];
         if (!repair) return;

         $('#am-repair-return-form').attr('action', repair.receive_url);
         $('#am-rr-closed-on').attr('min', repair.opened_on || '');
         $('#am-rr-repair-detail').text(
            repair.quantity + ' unit(s) · Sent on ' + (repair.opened_on_label || '-') +
            (repair.notes ? ' · ' + repair.notes : '')
         );
      }

      function openRepairReturnModal(assetId) {
         if (!lifecycleDataUrlTemplate) return;
         const url = lifecycleDataUrlTemplate.replace('__id__', encodeURIComponent(assetId));
         $.get(url, function(response) {
            const repairs = response && Array.isArray(response.open_repairs) ? response.open_repairs : [];
            if (!response || !response.asset || repairs.length === 0) {
               if (typeof showAlert === 'function') {
                  showAlert('info', 'No pending vendor repair found for this asset.');
               }
               if (page && typeof page.reloadTable === 'function') {
                  page.reloadTable();
               } else if (typeof assetsTable !== 'undefined' && assetsTable) {
                  assetsTable.ajax.reload(null, false);
               }
               return;
            }

            currentRepairAssetId = response.asset.id;
            openRepairsList = repairs;

            $('#am-rr-asset-info').text(
               response.asset.asset_name +
               (response.asset.asset_code ? ' (' + response.asset.asset_code + ')' : '')
            );

            const select = $('#am-rr-repair-select').empty();
            repairs.forEach((r, i) => {
               select.append(
                  $('<option>').val(i).text((r.vendor_name || 'Vendor') + ' — ' + r.quantity + ' unit(s)')
               );
            });

            const formEl = document.getElementById('am-repair-return-form');
            if (formEl) {
               formEl.reset();
               if (typeof formValidation !== 'undefined') {
                  formValidation.clear(formEl);
               }
            }
            $('#am-rr-closed-on').val(defaultReturnDate);
            $('#am-rr-repair-cost').val('0');
            if (page && typeof page.populateAccountDropdown === 'function') {
               $('#am-rr-payment-mode').val(page.cashModeVal);
               page.populateAccountDropdown($('#am-rr-bank-account-id'), $('#am-rr-payment-mode'), $('#am-rr-payment-bank-hint'), null, true);
            }
            syncSelectedRepair();
            syncRepairPaymentSection();
            $('#am-repair-return-modal').modal('show');
         }).fail(function(xhr) {
            if (typeof formValidation !== 'undefined') {
               formValidation.requestError(document.body, xhr, 'Could not load pending repairs.');
            }
         });
      }

      $(document).on('click', '.am-open-repair-return', function(e) {
         e.preventDefault();
         openRepairReturnModal($(this).data('id'));
      });

      $('#am-rr-repair-select').on('change', syncSelectedRepair);
      $('#am-rr-repair-cost').on('input change', syncRepairPaymentSection);

      $('#am-rr-paid-amount').on('input change', function() {
         const cost = Math.max(0, Number($('#am-rr-repair-cost').val() || 0));
         if (page && typeof page.syncPaymentStatusHint === 'function') {
            page.syncPaymentStatusHint($(this), $('#am-rr-payment-status-hint'), cost);
         }
      });

      $('#am-rr-bank-account-id').on('change', function() {
         if (page && typeof page.syncBankHint === 'function') {
            page.syncBankHint($(this), $('#am-rr-payment-bank-hint'));
         }
      });

      $('#am-rr-payment-mode').on('change', function() {
         if (page && typeof page.populateAccountDropdown === 'function') {
            page.populateAccountDropdown($('#am-rr-bank-account-id'), $(this), $('#am-rr-payment-bank-hint'), null, true);
         }
      });

      $('#am-rr-pay-full-btn').on('click', function() {
         const cost = Math.max(0, Number($('#am-rr-repair-cost').val() || 0));
         if (cost > 0) {
            $('#am-rr-paid-amount').val(cost.toFixed(2)).trigger('change').focus();
         }
      });

      if (page && typeof page.populateAccountDropdown === 'function') {
         page.populateAccountDropdown($('#am-rr-bank-account-id'), $('#am-rr-payment-mode'), $('#am-rr-payment-bank-hint'), null, true);
      }

      $('#am-repair-return-form').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

         const paidAmt = Math.max(0, Number($('#am-rr-paid-amount').val() || 0));
         const usedAccId = Number($('#am-rr-bank-account-id').val() || 0);
         const btn = $('#am-rr-submit-btn');
         const originalText = btn.text();
         btn.prop('disabled', true).text('Saving...');

         $.ajax({
            url: $(form).attr('action'),
            type: 'POST',
            data: $(form).serialize(),
            headers: {
               'Accept': 'application/json',
               'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
               btn.prop('disabled', false).text(originalText);

               if (paidAmt > 0 && usedAccId > 0 && page && typeof page.deductAccountBalance === 'function') {
                  page.deductAccountBalance(usedAccId, paidAmt);
                  if (typeof page.refreshAllAccountDropdowns === 'function') {
                     page.refreshAllAccountDropdowns();
                  }
               }

               $('#am-repair-return-modal').modal('hide');
               if (typeof showAlert === 'function') {
                  showAlert('success', response.message || 'Repair return recorded.');
               }
               if (page && typeof page.reloadTable === 'function') {
                  page.reloadTable();
               } else if (typeof assetsTable !== 'undefined' && assetsTable) {
                  assetsTable.ajax.reload(null, false);
               }
               if (typeof window.onAmRepairReturnSaved === 'function') {
                  window.onAmRepairReturnSaved(response);
               }
               currentRepairAssetId = null;
            },
            error: function(xhr) {
               btn.prop('disabled', false).text(originalText);
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(form, xhr, 'Failed to save repair return.');
               }
            }
         });
      });
   });
</script>
@endpush