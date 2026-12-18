<div class="modal fade" id="am-edit-asset-modal" tabindex="-1" aria-labelledby="am-edit-asset-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="am-edit-asset-form" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" id="am-edit-asset-id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-tools fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="am-edit-asset-modal-title">Edit Asset / Machine</h5>
                     <small class="text-muted">Update basic asset details. Quantity, purchase cost, and source vendor are disabled.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="asset_name" id="am-edit-asset-name" maxlength="150" placeholder=" " required>
                        <label class="form-label-joint" for="am-edit-asset-name">Asset / Machine Name*</label>
                     </div>
                  </div>
                  <div class="col-md-3">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="asset_code" id="am-edit-asset-code" maxlength="60" placeholder=" ">
                        <label class="form-label-joint" for="am-edit-asset-code">Asset Code / Tag</label>
                     </div>
                  </div>
                  <div class="col-md-3">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="category" id="am-edit-category" maxlength="80" placeholder=" ">
                        <label class="form-label-joint" for="am-edit-category">Category</label>
                     </div>
                  </div>

                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input class="form-control" name="serial_number" id="am-edit-serial-number" maxlength="100" placeholder=" ">
                        <label for="am-edit-serial-number" class="form-label-joint">Serial Number (1 unit max)</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select class="form-select" id="am-edit-vendor-id" disabled>
                           <option value="">None / Third Party / Opening Stock</option>
                           @foreach($purchaseVendors ?? [] as $vendor)
                           <option value="{{ $vendor->id }}">
                              {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                           </option>
                           @endforeach
                        </select>
                        <label for="am-edit-vendor-id" class="form-label-joint">Source Vendor (Disabled)</label>
                     </div>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" class="form-control" id="am-edit-total-qty" disabled>
                        <label class="form-label-joint" for="am-edit-total-qty">Total Quantity (Disabled)</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" step="0.01" class="form-control" id="am-edit-purchase-cost" disabled>
                        <label class="form-label-joint" for="am-edit-purchase-cost">Purchase Cost (&#8377;) (Disabled)</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="status" id="am-edit-status" required>
                           <option value="1">Active</option>
                           <option value="0">Inactive</option>
                        </select>
                        <label class="form-label-joint" for="am-edit-status">Status*</label>
                     </div>
                  </div>

                  <div class="col-12">
                     <div class="input-floating-wrap">
                        <textarea class="form-control" name="notes" id="am-edit-notes" maxlength="1000" rows="2" placeholder=" "></textarea>
                        <label class="form-label-joint" for="am-edit-notes">Notes / Remarks</label>
                     </div>
                  </div>
               </div>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn btn-primary" id="am-update-asset-btn">Update Asset</button>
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

      $(document).on('click', '.am-edit-asset', function() {
         const assetData = $(this).data();
         const freshVendorId = this.getAttribute('data-vendor_id') || '';

         $('#am-edit-asset-id').val(assetData.id);
         $('#am-edit-asset-name').val(assetData.asset_name);
         $('#am-edit-asset-code').val(assetData.asset_code);
         $('#am-edit-category').val(assetData.category);
         $('#am-edit-vendor-id').val(freshVendorId ? String(freshVendorId) : '').prop('disabled', true);
         $('#am-edit-total-qty').val(assetData.total_qty).prop('disabled', true);
         $('#am-edit-purchase-cost').val(assetData.purchase_cost).prop('disabled', true);
         $('#am-edit-serial-number').val(assetData.serial_number);
         $('#am-edit-status').val(assetData.status);
         $('#am-edit-notes').val(assetData.notes);
         $('#am-edit-asset-modal').modal('show');
      });

      $('#am-edit-asset-form').on('submit', function(event) {
         event.preventDefault();
         if (typeof formValidation !== 'undefined' && !formValidation.validate(this)) return;
         const assetId = $('#am-edit-asset-id').val();
         const actionButton = $('#am-update-asset-btn');
         actionButton.prop('disabled', true).text('Updating...');

         $.ajax({
            url: page.routes.update.replace('__record_id__', encodeURIComponent(assetId)),
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               actionButton.prop('disabled', false).text('Update Asset');
               $('#am-edit-asset-modal').modal('hide');
               if (typeof showAlert === 'function') showAlert('success', response.message);
               page.reloadTable();
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Update Asset');
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(document.getElementById('am-edit-asset-form'), xhr, 'Error updating asset.');
               }
            }
         });
      });
   });
</script>
@endpush