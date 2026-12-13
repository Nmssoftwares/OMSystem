<div class="modal fade"
   id="am-repair-return-modal"
   tabindex="-1"
   aria-labelledby="am-repair-return-modal-title"
   aria-hidden="true"
   data-default-date="{{ today()->toDateString() }}"
   data-lifecycle-url-template="{{ route('am.assets.lifecycle.data', ['id' => '__id__']) }}">
   <div class="modal-dialog modal-dialog-centered">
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
               </div>
            </div>

            <div class="modal-footer bg-light py-2">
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
      const modalEl = document.getElementById('am-repair-return-modal');
      const defaultReturnDate = modalEl ? (modalEl.getAttribute('data-default-date') || '') : '';
      const lifecycleDataUrlTemplate = modalEl ? (modalEl.getAttribute('data-lifecycle-url-template') || '') : '';
      let currentRepairAssetId = null;
      let openRepairsList = [];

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
               if (typeof assetsTable !== 'undefined' && assetsTable) {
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
            syncSelectedRepair();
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

      $('#am-repair-return-form').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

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
               $('#am-repair-return-modal').modal('hide');
               if (typeof showAlert === 'function') {
                  showAlert('success', response.message || 'Repair return recorded.');
               }
               if (typeof assetsTable !== 'undefined' && assetsTable) {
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