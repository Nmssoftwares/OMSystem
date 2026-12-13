<style>
   .am-lc-tabs {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 6px;
      padding: 5px;
      background-color: #f1f5f9;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
   }

   .am-lc-tabs .nav-link {
      width: 100%;
      border: 0;
      border-radius: 7px;
      padding: 9px 12px;
      font-size: 0.875rem;
      font-weight: 600;
      color: #475569;
      background: transparent;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      transition: all 0.15s ease;
   }

   .am-lc-tabs .nav-link:hover {
      color: #0f172a;
      background-color: rgba(255, 255, 255, 0.7);
   }

   .am-lc-tabs .nav-link.active {
      background-color: #ffffff;
      color: #0d6efd;
      box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
   }

   .am-lc-stock-strip {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      background-color: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      overflow: hidden;
   }

   .am-lc-stock-item {
      padding: 10px 6px;
      text-align: center;
      border-right: 1px solid #e2e8f0;
   }

   .am-lc-stock-item:last-child {
      border-right: 0;
   }

   @media (max-width: 767.98px) {
      .am-lc-stock-strip {
         grid-template-columns: repeat(3, 1fr);
      }

      .am-lc-stock-item:nth-child(3) {
         border-right: 0;
      }

      .am-lc-stock-item:nth-child(-n+3) {
         border-bottom: 1px solid #e2e8f0;
      }
   }
</style>

<div class="modal fade" id="am-lifecycle-modal" tabindex="-1" aria-labelledby="am-lifecycle-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-arrow-repeat fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="am-lifecycle-modal-title">
                     <span id="am-lc-asset-name">Asset Lifecycle</span>
                  </h5>
                  <small class="text-muted" id="am-lc-asset-meta"></small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>

         <div class="modal-body p-3 p-md-4">
            <!-- Compact Stock Strip -->
            <div class="am-lc-stock-strip mb-3">
               <div class="am-lc-stock-item">
                  <div class="small text-muted">Available</div>
                  <div class="fw-bold text-success fs-6" id="am-lc-available">0</div>
               </div>
               <div class="am-lc-stock-item">
                  <div class="small text-muted">Issued</div>
                  <div class="fw-bold text-primary fs-6" id="am-lc-issued">0</div>
               </div>
               <div class="am-lc-stock-item">
                  <div class="small text-muted">Needs Repair</div>
                  <div class="fw-bold text-dark fs-6" id="am-lc-needs-repair">0</div>
               </div>
               <div class="am-lc-stock-item">
                  <div class="small text-muted">Damaged</div>
                  <div class="fw-bold text-danger fs-6" id="am-lc-damaged">0</div>
               </div>
               <div class="am-lc-stock-item">
                  <div class="small text-muted">Under Repair</div>
                  <div class="fw-bold text-dark fs-6" id="am-lc-in-repair">0</div>
               </div>
               <div class="am-lc-stock-item">
                  <div class="small text-muted">Scrapped</div>
                  <div class="fw-bold text-secondary fs-6" id="am-lc-scrapped">0</div>
               </div>
            </div>

            <!-- Full-Width Segmented Tabs -->
            <ul class="nav am-lc-tabs mb-3" id="am-lc-tablist" role="tablist">
               <li class="nav-item" role="presentation">
                  <button class="nav-link active" id="am-lc-tab-purchase" data-bs-toggle="pill" data-bs-target="#am-lc-pane-purchase" data-am-lc-action="purchase" type="button" role="tab" aria-selected="true">
                     <i class="bi bi-cart-plus" aria-hidden="true"></i>
                     <span>Purchase</span>
                  </button>
               </li>
               <li class="nav-item" role="presentation">
                  <button class="nav-link" id="am-lc-tab-repair" data-bs-toggle="pill" data-bs-target="#am-lc-pane-repair" data-am-lc-action="repair" type="button" role="tab" aria-selected="false">
                     <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
                     <span>Send for Repair</span>
                  </button>
               </li>
               <li class="nav-item" role="presentation">
                  <button class="nav-link" id="am-lc-tab-scrap" data-bs-toggle="pill" data-bs-target="#am-lc-pane-scrap" data-am-lc-action="scrap" type="button" role="tab" aria-selected="false">
                     <i class="bi bi-trash3" aria-hidden="true"></i>
                     <span>Scrap</span>
                  </button>
               </li>
            </ul>

            <div class="tab-content pt-1">
               <!-- Purchase Form -->
               <div class="tab-pane fade show active" id="am-lc-pane-purchase" role="tabpanel">
                  <form id="am-lc-purchase-form" method="POST" class="row g-3" novalidate>
                     @csrf
                     <input type="hidden" name="vendor_name" id="am-lc-purchase-vendor-name">
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <select name="vendor_id" id="am-lc-purchase-vendor-id" class="form-select" required>
                              <option value="" selected disabled></option>
                              @foreach($purchaseVendors ?? [] as $vendor)
                              @php
                              $contact = $vendor->phone ?: ($vendor->email ?? '');
                              @endphp
                              <option value="{{ $vendor->id }}"
                                 data-name="{{ $vendor->vendor_name }}"
                                 data-contact="{{ $contact }}">
                                 {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                              </option>
                              @endforeach
                           </select>
                           <label class="form-label-joint" for="am-lc-purchase-vendor-id">Purchase Vendor*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <input name="invoice_number" id="am-lc-purchase-invoice" class="form-control" maxlength="100" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-purchase-invoice">Invoice Number*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <input name="vendor_contact" id="am-lc-purchase-vendor-contact" class="form-control" maxlength="150" placeholder=" ">
                           <label class="form-label-joint" for="am-lc-purchase-vendor-contact">Vendor Contact</label>
                        </div>
                     </div>
                     <div class="col-6 col-md-3">
                        <div class="input-floating-wrap">
                           <input type="number" name="quantity" id="am-lc-purchase-qty" class="form-control" min="1" max="100000" value="1" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-purchase-qty">Quantity*</label>
                        </div>
                     </div>
                     <div class="col-6 col-md-3">
                        <div class="input-floating-wrap">
                           <input type="number" name="unit_cost" id="am-lc-purchase-cost" class="form-control" min="0" step="0.01" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-purchase-cost">Unit Cost (&#8377;)*</label>
                        </div>
                     </div>
                     <div class="col-6 col-md-3">
                        <div class="input-floating-wrap">
                           <input type="date" name="opened_on" id="am-lc-purchase-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                           <label class="form-label-joint" for="am-lc-purchase-date">Purchase Date*</label>
                        </div>
                     </div>
                     <div class="col-6 col-md-3">
                        <div class="input-floating-wrap">
                           <input type="date" name="warranty_until" id="am-lc-purchase-warranty" class="form-control" placeholder=" " onkeydown="return false" onpaste="return false">
                           <label class="form-label-joint" for="am-lc-purchase-warranty">Warranty Until</label>
                        </div>
                     </div>
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input name="notes" id="am-lc-purchase-notes" class="form-control" maxlength="1000" placeholder=" ">
                           <label class="form-label-joint" for="am-lc-purchase-notes">Notes</label>
                        </div>
                     </div>
                  </form>
               </div>

               <!-- Send for Repair Form -->
               <div class="tab-pane fade" id="am-lc-pane-repair" role="tabpanel">
                  <form id="am-lc-repair-form" method="POST" class="row g-3" novalidate>
                     @csrf
                     <input type="hidden" name="vendor_name" id="am-lc-repair-vendor-name">
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <select name="source" id="am-lc-repair-source" class="form-select" required></select>
                           <label class="form-label-joint" for="am-lc-repair-source">Stock Bucket*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <input type="number" name="quantity" id="am-lc-repair-qty" class="form-control" min="1" value="1" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-repair-qty">Quantity*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <select name="vendor_id" id="am-lc-repair-vendor-id" class="form-select" required>
                              <option value="" selected disabled></option>
                              @foreach($repairVendors ?? [] as $vendor)
                              @php
                              $contact = $vendor->phone ?: ($vendor->email ?? '');
                              @endphp
                              <option value="{{ $vendor->id }}"
                                 data-name="{{ $vendor->vendor_name }}"
                                 data-contact="{{ $contact }}">
                                 {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                              </option>
                              @endforeach
                           </select>
                           <label class="form-label-joint" for="am-lc-repair-vendor-id">Repair Vendor*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <input name="vendor_contact" id="am-lc-repair-vendor-contact" class="form-control" maxlength="150" placeholder=" ">
                           <label class="form-label-joint" for="am-lc-repair-vendor-contact">Vendor Contact</label>
                        </div>
                     </div>
                     <div class="col-6 col-md-4">
                        <div class="input-floating-wrap">
                           <input type="date" name="opened_on" id="am-lc-repair-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                           <label class="form-label-joint" for="am-lc-repair-date">Sent Date*</label>
                        </div>
                     </div>
                     <div class="col-6 col-md-4">
                        <div class="input-floating-wrap">
                           <input type="date" name="expected_on" id="am-lc-repair-expected" class="form-control" placeholder=" " onkeydown="return false" onpaste="return false">
                           <label class="form-label-joint" for="am-lc-repair-expected">Expected Return</label>
                        </div>
                     </div>
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input name="notes" id="am-lc-repair-notes" class="form-control" maxlength="1000" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-repair-notes">Fault / Repair Notes*</label>
                        </div>
                     </div>
                  </form>
               </div>

               <!-- Scrap Form -->
               <div class="tab-pane fade" id="am-lc-pane-scrap" role="tabpanel">
                  <form id="am-lc-scrap-form" method="POST" class="row g-3" novalidate>
                     @csrf
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <select name="source" id="am-lc-scrap-source" class="form-select" required></select>
                           <label class="form-label-joint" for="am-lc-scrap-source">Stock Bucket*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <input type="number" name="quantity" id="am-lc-scrap-qty" class="form-control" min="1" value="1" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-scrap-qty">Quantity*</label>
                        </div>
                     </div>
                     <div class="col-md-4">
                        <div class="input-floating-wrap">
                           <input type="date" name="occurred_on" id="am-lc-scrap-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " onkeydown="return false" onpaste="return false" required>
                           <label class="form-label-joint" for="am-lc-scrap-date">Scrap Date*</label>
                        </div>
                     </div>
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input name="notes" id="am-lc-scrap-notes" class="form-control" maxlength="1000" placeholder=" " required>
                           <label class="form-label-joint" for="am-lc-scrap-notes">Reason for Scrap*</label>
                        </div>
                     </div>
                  </form>
               </div>
            </div>
         </div>

         <div class="modal-footer bg-light py-2">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" id="am-lc-footer-submit">Receive Stock</button>
         </div>
      </div>
   </div>
</div>

@push('scripts')
<script>
   jQuery(function($) {
      let currentLifecycleAssetId = null;
      let activeLifecycleAction = 'purchase';

      const actionConfig = {
         purchase: {
            form: '#am-lc-purchase-form',
            label: 'Receive Stock',
            btnClass: 'btn btn-primary'
         },
         repair: {
            form: '#am-lc-repair-form',
            label: 'Send to Repair',
            btnClass: 'btn btn-warning text-dark fw-semibold'
         },
         scrap: {
            form: '#am-lc-scrap-form',
            label: 'Mark as Scrapped',
            btnClass: 'btn btn-danger'
         }
      };

      function syncVendorSelection(selectId, nameInputId, contactInputId) {
         const selected = $(selectId).find('option:selected');
         $(nameInputId).val(selected.data('name') || '');
         const contact = selected.data('contact') || '';
         $(contactInputId).val(contact);
      }

      $('#am-lc-purchase-vendor-id').on('change', function() {
         syncVendorSelection('#am-lc-purchase-vendor-id', '#am-lc-purchase-vendor-name', '#am-lc-purchase-vendor-contact');
      });

      $('#am-lc-repair-vendor-id').on('change', function() {
         syncVendorSelection('#am-lc-repair-vendor-id', '#am-lc-repair-vendor-name', '#am-lc-repair-vendor-contact');
      });

      function syncFooterButton() {
         const cfg = actionConfig[activeLifecycleAction] || actionConfig.purchase;
         $('#am-lc-footer-submit')
            .attr('class', cfg.btnClass)
            .text(cfg.label);
      }

      $('#am-lc-tablist button[data-bs-toggle="pill"]').on('shown.bs.tab', function(e) {
         activeLifecycleAction = $(e.target).data('am-lc-action') || 'purchase';
         syncFooterButton();
      });

      function resetLifecycleTabs() {
         activeLifecycleAction = 'purchase';
         $('#am-lc-tablist .nav-link').removeClass('active').attr('aria-selected', 'false');
         $('#am-lc-tab-purchase').addClass('active').attr('aria-selected', 'true');
         $('#am-lc-pane-repair, #am-lc-pane-scrap').removeClass('show active');
         $('#am-lc-pane-purchase').addClass('show active');
         syncFooterButton();
      }

      function populateStockBuckets(asset) {
         const buckets = [{
               key: 'available_qty',
               label: 'Available',
               qty: Number(asset.available_qty || 0)
            },
            {
               key: 'needs_repair_qty',
               label: 'Needs Repair',
               qty: Number(asset.needs_repair_qty || 0)
            },
            {
               key: 'damaged_qty',
               label: 'Damaged',
               qty: Number(asset.damaged_qty || 0)
            },
         ];

         ['#am-lc-repair-source', '#am-lc-scrap-source'].forEach((selector) => {
            const select = $(selector);
            select.empty();
            buckets.forEach((b) => {
               const option = $('<option>')
                  .val(b.key)
                  .text(`${b.label} (${b.qty})`)
                  .prop('disabled', b.qty <= 0);
               select.append(option);
            });
            const firstEnabled = select.find('option:not(:disabled)').first();
            if (firstEnabled.length) {
               select.val(firstEnabled.val());
            }
         });
      }

      function renderLifecycleData(asset) {
         currentLifecycleAssetId = asset.id;
         $('#am-lc-asset-name').text(asset.asset_name);

         const metaParts = [];
         if (asset.asset_code) metaParts.push('Code: ' + asset.asset_code);
         if (asset.serial_number) metaParts.push('Serial: ' + asset.serial_number);
         $('#am-lc-asset-meta').text(metaParts.join(' · '));

         $('#am-lc-available').text(asset.status ? Number(asset.available_qty || 0) : 0);
         $('#am-lc-issued').text(Number(asset.issued_qty || 0));
         $('#am-lc-needs-repair').text(Number(asset.needs_repair_qty || 0));
         $('#am-lc-damaged').text(Number(asset.damaged_qty || 0));
         $('#am-lc-in-repair').text(Number(asset.in_repair_qty || 0));
         $('#am-lc-scrapped').text(Number(asset.scrapped_qty || 0));

         $('#am-lc-purchase-qty').attr('max', asset.serial_number ? 1 : 100000);
         populateStockBuckets(asset);

         const baseLifecycleUrl = "{{ route('am.assets.lifecycle.show', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(asset.id));
         $('#am-lc-purchase-form').attr('action', baseLifecycleUrl + '/purchases');
         $('#am-lc-repair-form').attr('action', baseLifecycleUrl + '/repairs');
         $('#am-lc-scrap-form').attr('action', baseLifecycleUrl + '/scrap');

         syncFooterButton();
      }

      function loadLifecycleModal(assetId, resetTab = false) {
         const url = "{{ route('am.assets.lifecycle.data', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(assetId));
         $.get(url, function(response) {
            if (response && response.asset) {
               if (resetTab) {
                  resetLifecycleTabs();
               }
               renderLifecycleData(response.asset);
               $('#am-lifecycle-modal').modal('show');
            }
         }).fail(function(xhr) {
            if (typeof formValidation !== 'undefined') {
               formValidation.requestError(document.body, xhr, 'Could not load asset lifecycle details.');
            }
         });
      }

      $(document).on('click', '.am-open-lifecycle', function(e) {
         e.preventDefault();
         loadLifecycleModal($(this).data('id'), true);
      });

      $('#am-lc-footer-submit').on('click', function() {
         const cfg = actionConfig[activeLifecycleAction] || actionConfig.purchase;
         $(cfg.form).trigger('submit');
      });

      function handleLifecycleSubmit(formSelector) {
         $(formSelector).on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

            const btn = $('#am-lc-footer-submit');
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
                  form.reset();
                  $(form).find('input[name="vendor_name"]').val('');
                  if (typeof showAlert === 'function') {
                     showAlert('success', response.message || 'Lifecycle updated.');
                  }
                  if (typeof assetsTable !== 'undefined' && assetsTable) {
                     assetsTable.ajax.reload(null, false);
                  }
                  if (currentLifecycleAssetId) {
                     loadLifecycleModal(currentLifecycleAssetId, false);
                  }
               },
               error: function(xhr) {
                  btn.prop('disabled', false).text(originalText);
                  if (typeof formValidation !== 'undefined') {
                     formValidation.requestError(form, xhr, 'Failed to save lifecycle update.');
                  }
               }
            });
         });
      }

      handleLifecycleSubmit('#am-lc-purchase-form');
      handleLifecycleSubmit('#am-lc-repair-form');
      handleLifecycleSubmit('#am-lc-scrap-form');
   });
</script>
@endpush