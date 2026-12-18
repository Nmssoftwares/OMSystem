@extends('am.layouts.app')

@section('content')
<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="view-page-title mb-0"><i class="bi bi-tools text-primary me-1" aria-hidden="true"></i>Assets &amp; Machines</h1>
            <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
               <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                  <div class="view-page-search">
                     <i class="bi bi-search" aria-hidden="true"></i>
                     <input type="text" class="form-control" id="customTableSearch" placeholder="Search assets..." aria-label="Search assets">
                  </div>

                  <div class="btn-group btn-group-sm view-page-exports" role="group" aria-label="Export">
                     <button type="button" class="btn" id="customExcelBtn" title="Download Excel">
                        <i class="bi bi-file-earmark-excel text-success" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">Excel</span>
                     </button>
                     <button type="button" class="btn" id="customPdfBtn" title="Download PDF">
                        <i class="bi bi-file-earmark-pdf text-danger" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">PDF</span>
                     </button>
                  </div>

                  <div class="card-edge-filter-wrap">
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Assets">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu">
                        <label class="form-label small fw-semibold text-muted mb-1" for="am-assets-condition-filter">Filter by Condition:</label>
                        <select class="form-select mb-2" id="am-assets-condition-filter">
                           <option value="">All Conditions</option>
                           @foreach($conditionLabels as $value => $label)
                           <option value="{{ $value }}">{{ $label }}</option>
                           @endforeach
                        </select>

                        <label class="form-label small fw-semibold text-muted mb-1" for="am-assets-status-filter">Filter by Status:</label>
                        <select class="form-select" id="am-assets-status-filter">
                           <option value="">All Active &amp; Inactive</option>
                           <option value="1">Active</option>
                           <option value="0">Inactive</option>
                           <option value="archived">Archived</option>
                        </select>
                     </div>
                  </div>
               </div>

               <button type="button" title="Add Asset" class="btn view-page-action" data-bs-toggle="modal" data-bs-target="#am-add-asset-modal">
                  <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Asset
               </button>
            </div>
         </header>

         <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100" id="am-assets-table">
                  <thead>
                     <tr>
                        <th>Asset / Machine</th>
                        <th>Stock (Total / Available)</th>
                        <th class="text-end">Purchase Cost</th>
                        <th class="text-center">Condition</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Action</th>
                     </tr>
                  </thead>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>

@include('am.partials.add-asset-modal')
@include('am.partials.edit-asset-modal')
@include('am.partials.add-stock-modal')
@include('am.partials.delete-asset-modal')
@include('am.partials.asset-lifecycle-modal')
@include('am.partials.repair-return-modal')
@endsection

@section('scripts')
@php
$amAccountsPayload = collect($bankAccounts ?? [])->map(function ($acc) {
$accNoStr = (string) $acc->account_number;
$lastFour = strlen($accNoStr) > 4 ? substr($accNoStr, -4) : $accNoStr;
$isCash = (bool) $acc->is_system_default || (int) $acc->account_type === \App\Models\BaCompanyAccount::TYPE_CASH;
return [
'id' => (int) $acc->id,
'bank_name' => $acc->bank_name,
'account_number' => $accNoStr,
'last_four' => $lastFour,
'current_balance' => (float) $acc->current_balance,
'is_default' => (bool) $acc->is_default,
'is_system_default' => (bool) $acc->is_system_default,
'is_cash_account' => $isCash,
];
})->values();
@endphp

<div id="amAccountsMetaHolder"
   data-accounts="{{ json_encode($amAccountsPayload) }}"
   data-default-cash-id="{{ (int) ($defaultCashAccountId ?? 0) }}"
   data-cash-mode-val="{{ (int) \App\Models\AmVendorPayment::MODE_CASH }}"
   class="d-none"></div>

<script>
   let assetsTable;
   const amMetaEl = document.getElementById('amAccountsMetaHolder');
   const amCompanyAccounts = JSON.parse((amMetaEl && amMetaEl.dataset.accounts) ? amMetaEl.dataset.accounts : '[]');
   const amDefaultCashAccountId = Number((amMetaEl && amMetaEl.dataset.defaultCashId) ? amMetaEl.dataset.defaultCashId : 0);
   const amCashModeVal = String((amMetaEl && amMetaEl.dataset.cashModeVal) ? amMetaEl.dataset.cashModeVal : '1');

   jQuery(function($) {
      let currentAddTotalAmount = 0;
      let currentStockTotalAmount = 0;

      function formatInr(amount) {
         return Number(amount || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
         });
      }

      function populateAccountDropdown($select, $modeSelect, $hintEl, preferredAccountId = null, autoSelectDefault = true) {
         const isCashMode = String($modeSelect.val() || '') === amCashModeVal;

         const filtered = amCompanyAccounts.filter(function(acc) {
            return isCashMode ? true : !acc.is_cash_account;
         });

         $select.empty();
         $select.append('<option value="" data-balance="">Select Account</option>');

         filtered.forEach(function(acc) {
            const badge = acc.is_cash_account ? ' [Default Cash]' : (acc.is_default ? ' [Default]' : '');
            const text = `${acc.bank_name} (${acc.last_four})${badge} — ₹${formatInr(acc.current_balance)}`;
            $select.append($('<option>', {
               value: acc.id,
               text: text,
               'data-balance': Number(acc.current_balance || 0).toFixed(2)
            }));
         });

         let chosenId = '';
         if (preferredAccountId && filtered.some(acc => Number(acc.id) === Number(preferredAccountId))) {
            chosenId = String(preferredAccountId);
         } else if (autoSelectDefault) {
            if (isCashMode) {
               const cashAcc = filtered.find(acc => acc.is_cash_account || Number(acc.id) === amDefaultCashAccountId);
               if (cashAcc) chosenId = String(cashAcc.id);
            } else {
               const bankAcc = filtered.find(acc => acc.is_default) || filtered[0];
               if (bankAcc) chosenId = String(bankAcc.id);
            }
         }

         $select.val(chosenId);
         syncBankHint($select, $hintEl);
      }

      function syncBankHint($select, $hintEl) {
         const selected = $select.find('option:selected');
         const bal = selected.attr('data-balance');
         if (bal === undefined || bal === '') {
            $hintEl.text('');
            return;
         }
         $hintEl.html('Available: <strong>&#8377;' + formatInr(bal) + '</strong>');
      }

      function syncPaymentStatusHint($paidInput, $hintEl, totalAmount) {
         const paidRaw = $paidInput.val();
         const paid = Math.max(0, Number(paidRaw || 0));

         if (paidRaw === '' || paid <= 0) {
            $hintEl.removeClass('text-danger text-info text-success').addClass('text-muted').text('');
            return;
         }

         const diff = Math.round((totalAmount - paid) * 100) / 100;
         if (diff > 0) {
            $hintEl.removeClass('text-muted text-info text-success')
               .addClass('text-danger fw-semibold')
               .html('Remaining Due: &#8377;' + formatInr(diff));
         } else if (diff < 0) {
            $hintEl.removeClass('text-muted text-danger text-success')
               .addClass('text-info fw-semibold')
               .html('Advance Credit: &#8377;' + formatInr(Math.abs(diff)));
         } else {
            $hintEl.removeClass('text-muted text-danger text-info')
               .addClass('text-success fw-semibold')
               .html('Full Bill Settled');
         }
      }

      function syncAddTotalAmount() {
         const qty = Math.max(0, Number($('#am-add-total-qty').val() || 0));
         const cost = Math.max(0, Number($('#am-add-purchase-cost').val() || 0));
         currentAddTotalAmount = Math.round(qty * cost * 100) / 100;

         $('#am-add-total-amount-preview').html('Total Amount: <strong>&#8377;' + formatInr(currentAddTotalAmount) + '</strong>');
         $('#am-add-pay-full-btn').toggleClass('d-none', currentAddTotalAmount <= 0);
         syncPaymentStatusHint($('#am-add-paid-amount'), $('#am-add-payment-status-hint'), currentAddTotalAmount);
      }

      function syncAddStockTotalAmount() {
         const qty = Math.max(0, Number($('#am-add-stock-qty').val() || 0));
         const cost = Math.max(0, Number($('#am-add-stock-cost').val() || 0));
         currentStockTotalAmount = Math.round(qty * cost * 100) / 100;

         $('#am-add-stock-total-preview').html('Total Amount: <strong>&#8377;' + formatInr(currentStockTotalAmount) + '</strong>');
         $('#am-stock-pay-full-btn').toggleClass('d-none', currentStockTotalAmount <= 0);
         syncPaymentStatusHint($('#am-add-stock-paid-amount'), $('#am-stock-payment-status-hint'), currentStockTotalAmount);
      }

      $('#am-add-total-qty, #am-add-purchase-cost').on('input change', syncAddTotalAmount);
      $('#am-add-paid-amount').on('input change', function() {
         syncPaymentStatusHint($(this), $('#am-add-payment-status-hint'), currentAddTotalAmount);
      });
      $('#am-add-bank-account-id').on('change', function() {
         syncBankHint($(this), $('#am-add-payment-bank-hint'));
      });
      $('#am-add-payment-mode').on('change', function() {
         populateAccountDropdown($('#am-add-bank-account-id'), $(this), $('#am-add-payment-bank-hint'), null, true);
      });

      $('#am-add-pay-full-btn').on('click', function() {
         if (currentAddTotalAmount > 0) {
            $('#am-add-paid-amount').val(currentAddTotalAmount.toFixed(2)).trigger('change').focus();
         }
      });

      $('#am-add-stock-qty, #am-add-stock-cost').on('input change', syncAddStockTotalAmount);
      $('#am-add-stock-paid-amount').on('input change', function() {
         syncPaymentStatusHint($(this), $('#am-stock-payment-status-hint'), currentStockTotalAmount);
      });
      $('#am-add-stock-bank-account-id').on('change', function() {
         syncBankHint($(this), $('#am-stock-payment-bank-hint'));
      });
      $('#am-add-stock-payment-mode').on('change', function() {
         populateAccountDropdown($('#am-add-stock-bank-account-id'), $(this), $('#am-stock-payment-bank-hint'), null, true);
      });

      $('#am-stock-pay-full-btn').on('click', function() {
         if (currentStockTotalAmount > 0) {
            $('#am-add-stock-paid-amount').val(currentStockTotalAmount.toFixed(2)).trigger('change').focus();
         }
      });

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

      $('#am-add-serial-number').on('input change', syncSerializedInitialQty);
      $('#am-add-asset-modal').on('shown.bs.modal', function() {
         if (!$('#am-add-total-qty').val()) {
            $('#am-add-total-qty').val(1);
         }
         syncSerializedInitialQty();
         syncAddTotalAmount();
         populateAccountDropdown($('#am-add-bank-account-id'), $('#am-add-payment-mode'), $('#am-add-payment-bank-hint'), $('#am-add-bank-account-id').val() || null, true);
      });
      $('#am-add-asset-modal').on('hidden.bs.modal', function() {
         $('#am-add-total-qty').prop('readOnly', false);
      });

      populateAccountDropdown($('#am-add-bank-account-id'), $('#am-add-payment-mode'), $('#am-add-payment-bank-hint'), null, true);
      populateAccountDropdown($('#am-add-stock-bank-account-id'), $('#am-add-stock-payment-mode'), $('#am-stock-payment-bank-hint'), null, true);

      assetsTable = $('#am-assets-table').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('am.assets.datatable') }}",
            data: function(requestData) {
               requestData.condition_status = $('#am-assets-condition-filter').val();
               requestData.status = $('#am-assets-status-filter').val();
            }
         },
         dom: 'Bfrtip',
         buttons: [{
            extend: 'excel',
            text: 'Excel',
            className: 'buttons-excel dt-button',
            exportOptions: {
               columns: [0, 1, 2, 3],
               format: {
                  body: function(data) {
                     return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }],
         columns: [{
               data: 'asset_info',
               name: 'asset_name'
            },
            {
               data: 'stock_col',
               name: 'total_qty'
            },
            {
               data: 'cost_col',
               name: 'purchase_cost',
               className: 'text-end'
            },
            {
               data: 'condition_badge',
               name: 'condition_status',
               className: 'text-center'
            },
            {
               data: 'status_badge',
               name: 'status',
               className: 'text-center',
               orderable: false,
               searchable: false
            },
            {
               data: 'action',
               name: 'action',
               className: 'text-center',
               orderable: false,
               searchable: false
            }
         ]
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(assetsTable);
         OmsTableUI.bindExcel(assetsTable);
         OmsTableUI.bindPdf("{{ route('am.assets.export.pdf') }}", {
            condition_status: '#am-assets-condition-filter',
            status: '#am-assets-status-filter'
         });
         OmsTableUI.bindEdgeFilter({
            changeSelectors: '#am-assets-condition-filter, #am-assets-status-filter',
            onChange: () => assetsTable.ajax.reload()
         });
      } else {
         let searchTimer;
         $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => assetsTable.search(val).draw(), 250);
         });
         $('#customExcelBtn').on('click', function() {
            assetsTable.button('.buttons-excel').trigger();
         });
         $('#customPdfBtn').on('click', function() {
            window.location.href = "{{ route('am.assets.export.pdf') }}";
         });
         $('#am-assets-condition-filter, #am-assets-status-filter').on('change', function() {
            assetsTable.ajax.reload();
         });
      }

      $('#am-add-asset-form').on('submit', function(event) {
         event.preventDefault();
         if (!formValidation.validate(this)) return;

         const paidAmt = Math.max(0, Number($('#am-add-paid-amount').val() || 0));
         const usedAccId = Number($('#am-add-bank-account-id').val() || 0);
         const actionButton = $('#am-save-asset-btn');
         actionButton.prop('disabled', true).text('Saving...');

         $.ajax({
            url: "{{ route('am.assets.store') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               actionButton.prop('disabled', false).text('Save Asset');

               if (paidAmt > 0 && usedAccId > 0) {
                  const targetAcc = amCompanyAccounts.find(acc => Number(acc.id) === usedAccId);
                  if (targetAcc) {
                     targetAcc.current_balance = Math.round((Number(targetAcc.current_balance || 0) - paidAmt) * 100) / 100;
                  }
               }

               $('#am-add-asset-modal').modal('hide');
               $('#am-add-asset-form')[0].reset();
               $('#am-add-total-qty').val(1).prop('readOnly', false);
               syncAddTotalAmount();
               populateAccountDropdown($('#am-add-bank-account-id'), $('#am-add-payment-mode'), $('#am-add-payment-bank-hint'), null, true);
               populateAccountDropdown($('#am-add-stock-bank-account-id'), $('#am-add-stock-payment-mode'), $('#am-stock-payment-bank-hint'), null, true);
               if (typeof showAlert === 'function') showAlert('success', response.message);
               assetsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Save Asset');
               formValidation.requestError(document.getElementById('am-add-asset-form'), xhr, 'Error saving asset.');
            }
         });
      });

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
         if (!formValidation.validate(this)) return;
         const assetId = $('#am-edit-asset-id').val();
         const actionButton = $('#am-update-asset-btn');
         actionButton.prop('disabled', true).text('Updating...');

         $.ajax({
            url: @js(route('am.assets.update', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assetId)),
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               actionButton.prop('disabled', false).text('Update Asset');
               $('#am-edit-asset-modal').modal('hide');
               if (typeof showAlert === 'function') showAlert('success', response.message);
               assetsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Update Asset');
               formValidation.requestError(document.getElementById('am-edit-asset-form'), xhr, 'Error updating asset.');
            }
         });
      });

      $(document).on('click', '.am-add-stock', function() {
         $('#am-stock-asset-id').val($(this).data('id'));
         $('#am-stock-asset-name').text($(this).data('name'));
         $('#am-add-stock-qty').val(1);
         $('#am-add-stock-cost').val($(this).data('cost') !== undefined && $(this).data('cost') !== '' ? $(this).data('cost') : '');
         $('#am-add-stock-vendor-id').val('');
         $('#am-add-stock-invoice').val('');
         $('#am-add-stock-notes').val('');
         $('#am-add-stock-paid-amount').val('');
         $('#am-add-stock-payment-mode').val(amCashModeVal);
         $('#am-add-stock-payment-ref').val('');
         $('#am-add-stock-payment-notes').val('');
         populateAccountDropdown($('#am-add-stock-bank-account-id'), $('#am-add-stock-payment-mode'), $('#am-stock-payment-bank-hint'), null, true);
         syncAddStockTotalAmount();
         $('#am-add-stock-modal').modal('show');
      });

      $('#am-add-stock-form').on('submit', function(event) {
         event.preventDefault();
         if (!formValidation.validate(this)) return;
         const assetId = $('#am-stock-asset-id').val();
         const paidAmt = Math.max(0, Number($('#am-add-stock-paid-amount').val() || 0));
         const usedAccId = Number($('#am-add-stock-bank-account-id').val() || 0);
         const actionButton = $('#am-confirm-add-stock-btn');
         actionButton.prop('disabled', true).text('Adding...');

         $.ajax({
            url: @js(route('am.assets.add-stock', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assetId)),
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               actionButton.prop('disabled', false).text('Add Stock');

               if (paidAmt > 0 && usedAccId > 0) {
                  const targetAcc = amCompanyAccounts.find(acc => Number(acc.id) === usedAccId);
                  if (targetAcc) {
                     targetAcc.current_balance = Math.round((Number(targetAcc.current_balance || 0) - paidAmt) * 100) / 100;
                  }
               }

               $('#am-add-stock-modal').modal('hide');
               populateAccountDropdown($('#am-add-bank-account-id'), $('#am-add-payment-mode'), $('#am-add-payment-bank-hint'), $('#am-add-bank-account-id').val() || null, false);
               populateAccountDropdown($('#am-add-stock-bank-account-id'), $('#am-add-stock-payment-mode'), $('#am-stock-payment-bank-hint'), null, true);
               if (typeof showAlert === 'function') showAlert('success', response.message);
               assetsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Add Stock');
               formValidation.requestError(document.getElementById('am-add-stock-form'), xhr, 'Error adding stock.');
            }
         });
      });

      $(document).on('change', '.am-asset-status-toggle', function() {
         const toggle = this;
         const scope = document.getElementById('am-assets-table').closest('.card-soft');
         const assetId = $(this).data('id');
         const status = $(this).is(':checked') ? 1 : 0;
         formValidation.clear(scope);
         toggle.disabled = true;
         $.ajax({
            url: "{{ route('am.assets.update-status') }}",
            type: 'POST',
            data: {
               id: assetId,
               status: status,
               _token: "{{ csrf_token() }}"
            },
            success: function(response) {
               if (typeof showAlert === 'function') showAlert('success', response.message);
            },
            error: function(xhr) {
               toggle.checked = !status;
               formValidation.requestError(scope, xhr, 'Error updating asset status.');
            },
            complete: function() {
               toggle.disabled = false;
            }
         });
      });

      $(document).on('click', '.am-delete-asset', function() {
         $('#am-delete-asset-id').val($(this).data('id'));
         $('#am-delete-asset-modal').modal('show');
      });

      $('#am-confirm-delete-asset-btn').on('click', function() {
         const modal = document.getElementById('am-delete-asset-modal');
         formValidation.clear(modal);
         const assetId = $('#am-delete-asset-id').val();
         const actionButton = $(this);
         actionButton.prop('disabled', true).text('Archiving...');

         $.ajax({
            url: @js(route('am.assets.destroy', ['id' => '__record_id__'])).replace('__record_id__', encodeURIComponent(assetId)),
            type: 'POST',
            data: {
               _method: 'DELETE',
               _token: "{{ csrf_token() }}"
            },
            success: function(response) {
               actionButton.prop('disabled', false).text('Archive Asset');
               if (response.status === 'success') {
                  $('#am-delete-asset-modal').modal('hide');
                  if (typeof showAlert === 'function') showAlert('success', response.message);
                  assetsTable.ajax.reload(null, false);
               } else {
                  formValidation.formError(modal, response.message || 'Error archiving asset.');
               }
            },
            error: function(xhr) {
               actionButton.prop('disabled', false).text('Archive Asset');
               formValidation.requestError(modal, xhr, 'Error deleting asset.');
            }
         });
      });
   });
</script>
@endsection