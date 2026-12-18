<div class="modal fade" id="am-delete-asset-modal" tabindex="-1" aria-labelledby="am-delete-asset-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-archive fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="am-delete-asset-modal-title">Archive Asset?</h5>
                  <small class="text-muted">Lifecycle history remains available.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <p class="text-muted mb-0">This asset will be archived. Its lifecycle history will remain available.</p>
            <input type="hidden" id="am-delete-asset-id">
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger" id="am-confirm-delete-asset-btn">Archive Asset</button>
         </div>
      </div>
   </div>
</div>

@push('scripts')
<script>
   jQuery(function($) {
      const page = window.AmAssetsPage;
      if (!page) return;

      $(document).on('click', '.am-delete-asset', function() {
         $('#am-delete-asset-id').val($(this).data('id'));
         $('#am-delete-asset-modal').modal('show');
      });

      $('#am-confirm-delete-asset-btn').on('click', function() {
         const modal = document.getElementById('am-delete-asset-modal');
         if (typeof formValidation !== 'undefined') {
            formValidation.clear(modal);
         }
         const assetId = $('#am-delete-asset-id').val();
         const actionButton = $(this);
         actionButton.prop('disabled', true).text('Archiving...');

         $.ajax({
            url: page.routes.destroy.replace('__record_id__', encodeURIComponent(assetId)),
            type: 'POST',
            data: {
               _method: 'DELETE',
               _token: page.csrfToken
            },
            success: function(response) {
               actionButton.prop('disabled', false).text('Archive Asset');
               if (response.status === 'success') {
                  $('#am-delete-asset-modal').modal('hide');
                  if (typeof showAlert === 'function') showAlert('success', response.message);
                  page.reloadTable();
               } else if (typeof formValidation !== 'undefined') {
                  formValidation.formError(modal, response.message || 'Error archiving asset.');
               }
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Archive Asset');
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(modal, xhr, 'Error deleting asset.');
               }
            }
         });
      });
   });
</script>
@endpush