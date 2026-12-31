@extends('shared.layouts.app')

@section('content')
<style>
   #am-assets-table_wrapper .dt-buttons,
   #am-assets-table_wrapper .dataTables_filter {
      display: none !important;
   }

   .card-edge-filter-btn {
      position: relative;
   }

   .card-edge-filter-btn.has-active-filters {
      background-color: #334e68 !important;
      color: #ffffff !important;
      border-color: #334e68 !important;
   }

   .card-edge-filter-btn .filter-active-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      min-width: 17px;
      height: 17px;
      padding: 0 4px;
      border-radius: 999px;
      background-color: #dc2626;
      color: #ffffff;
      font-size: 0.65rem;
      font-weight: 700;
      line-height: 17px;
      text-align: center;
      display: none;
      box-shadow: 0 0 0 2px #ffffff;
   }

   .card-edge-filter-btn.has-active-filters .filter-active-badge {
      display: inline-block;
   }

   [data-theme="dark"] .card-edge-filter-btn .filter-active-badge {
      box-shadow: 0 0 0 2px #1e293b;
   }
</style>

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
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Assets" aria-label="Filter Assets" aria-expanded="false" aria-controls="customFilterMenu">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                        <span class="filter-active-badge" id="filterActiveCount">0</span>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                           <span class="small fw-bold text-dark">Filter Assets</span>
                           <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="am-assets-reset-filters" style="font-size: 0.75rem;">
                              <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                           </button>
                        </div>

                        <div class="mb-2">
                           <label class="form-label small fw-semibold text-muted mb-1" for="am-assets-condition-filter">Condition</label>
                           <select class="form-select form-select-sm" id="am-assets-condition-filter">
                              <option value="">All Conditions</option>
                              @foreach($conditionLabels as $value => $label)
                              <option value="{{ $value }}">{{ $label }}</option>
                              @endforeach
                           </select>
                        </div>

                        <div>
                           <label class="form-label small fw-semibold text-muted mb-1" for="am-assets-status-filter">Status</label>
                           <select class="form-select form-select-sm" id="am-assets-status-filter">
                              <option value="">All Active &amp; Inactive</option>
                              <option value="1">Active</option>
                              <option value="0">Inactive</option>
                              <option value="archived">Archived</option>
                           </select>
                        </div>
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
   data-accounts='@json($amAccountsPayload)'
   data-default-cash-id="{{ (int) ($defaultCashAccountId ?? 0) }}"
   data-cash-mode-val="{{ (int) \App\Models\AmVendorPayment::MODE_CASH }}"
   class="d-none"></div>

<script>
   let assetsTable;

   (function() {
      const amMetaEl = document.getElementById('amAccountsMetaHolder');
      const accounts = JSON.parse((amMetaEl && amMetaEl.dataset.accounts) ? amMetaEl.dataset.accounts : '[]');
      const defaultCashId = Number((amMetaEl && amMetaEl.dataset.defaultCashId) ? amMetaEl.dataset.defaultCashId : 0);
      const cashModeVal = String((amMetaEl && amMetaEl.dataset.cashModeVal) ? amMetaEl.dataset.cashModeVal : '1');

      const filterSelectors = {
         condition: '#am-assets-condition-filter',
         status: '#am-assets-status-filter'
      };

      function formatInr(amount) {
         return Number(amount || 0).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
         });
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

      function populateAccountDropdown($select, $modeSelect, $hintEl, preferredAccountId = null, autoSelectDefault = true) {
         const isCashMode = String($modeSelect.val() || '') === cashModeVal;
         const filtered = accounts.filter(acc => isCashMode ? true : !acc.is_cash_account);

         $select.empty();
         $select.append('<option value="" data-balance="">Select Account</option>');

         filtered.forEach(function(acc) {
            const badge = acc.is_cash_account ? ' [Default Cash]' : (acc.is_default ? ' [Default]' : '');
            const text = `${acc.bank_name} (${acc.last_four})${badge} — ₹${formatInr(acc.current_balance)}`;
            $select.append(jQuery('<option>', {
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
               const cashAcc = filtered.find(acc => acc.is_cash_account || Number(acc.id) === defaultCashId);
               if (cashAcc) chosenId = String(cashAcc.id);
            } else {
               const bankAcc = filtered.find(acc => acc.is_default) || filtered[0];
               if (bankAcc) chosenId = String(bankAcc.id);
            }
         }

         $select.val(chosenId);
         syncBankHint($select, $hintEl);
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

      function deductAccountBalance(accountId, paidAmount) {
         const targetAcc = accounts.find(acc => Number(acc.id) === Number(accountId));
         if (targetAcc) {
            targetAcc.current_balance = Math.round((Number(targetAcc.current_balance || 0) - Number(paidAmount || 0)) * 100) / 100;
         }
      }

      function refreshAllAccountDropdowns() {
         const configs = [
            ['#am-add-bank-account-id', '#am-add-payment-mode', '#am-add-payment-bank-hint'],
            ['#am-add-stock-bank-account-id', '#am-add-stock-payment-mode', '#am-stock-payment-bank-hint'],
            ['#am-rr-bank-account-id', '#am-rr-payment-mode', '#am-rr-payment-bank-hint']
         ];
         configs.forEach(function([sel, mode, hint]) {
            const $sel = jQuery(sel);
            if ($sel.length) {
               populateAccountDropdown($sel, jQuery(mode), jQuery(hint), $sel.val() || null, false);
            }
         });
      }

      function syncVendorContact(selectSelector, contactSelector, nameSelector = null) {
         const $opt = jQuery(selectSelector).find('option:selected');
         if (nameSelector) {
            jQuery(nameSelector).val($opt.data('name') || '');
         }
         jQuery(contactSelector).val($opt.data('contact') || '');
      }

      function submitAjax(options) {
         const $form = jQuery(options.form);
         const $btn = jQuery(options.button);
         const originalHtml = $btn.data('originalHtml') || $btn.html();
         $btn.data('originalHtml', originalHtml);

         if (typeof formValidation !== 'undefined' && options.validate !== false) {
            if (!formValidation.validate($form[0])) return null;
         }

         $btn.prop('disabled', true).text(options.loadingText || 'Saving...');

         return jQuery.ajax({
            url: options.url || $form.attr('action'),
            type: options.type || $form.attr('method') || 'POST',
            data: options.data || $form.serialize(),
            headers: {
               'Accept': 'application/json',
               'X-Requested-With': 'XMLHttpRequest'
            }
         }).done(function(response) {
            if (typeof showAlert === 'function') {
               showAlert('success', response.message || options.successMessage || 'Saved successfully.');
            }
            if (options.deductAccount) {
               deductAccountBalance(options.deductAccount.accountId, options.deductAccount.amount);
               refreshAllAccountDropdowns();
            }
            if (options.reloadTable !== false && assetsTable) {
               assetsTable.ajax.reload(null, false);
            }
            if (typeof options.onSuccess === 'function') {
               options.onSuccess(response);
            }
         }).fail(function(xhr) {
            if (typeof formValidation !== 'undefined') {
               formValidation.requestError($form[0], xhr, options.errorMessage || 'Request failed.');
            }
            if (typeof options.onError === 'function') {
               options.onError(xhr);
            }
         }).always(function() {
            $btn.prop('disabled', false).html($btn.data('originalHtml'));
         });
      }

      function getFilters() {
         return {
            condition_status: jQuery(filterSelectors.condition).val() || '',
            status: jQuery(filterSelectors.status).val() || ''
         };
      }

      function syncFilterIndicator() {
         let activeCount = 0;

         Object.values(filterSelectors).forEach(function(selector) {
            const $el = jQuery(selector);
            const val = $el.val();
            if (val !== null && String(val).trim() !== '') {
               activeCount++;
               $el.addClass('border-primary');
            } else {
               $el.removeClass('border-primary');
            }
         });

         const $btn = jQuery('#customFilterToggleBtn');
         const $badge = jQuery('#filterActiveCount');
         const $resetBtn = jQuery('#am-assets-reset-filters');

         if (activeCount > 0) {
            $btn.addClass('has-active-filters').attr('title', `Filter Assets (${activeCount} active)`);
            $badge.text(activeCount);
            $resetBtn.removeClass('d-none');
         } else {
            $btn.removeClass('has-active-filters').attr('title', 'Filter Assets');
            $badge.text('0');
            $resetBtn.addClass('d-none');
         }
      }

      window.AmAssetsPage = {
         accounts: accounts,
         defaultCashAccountId: defaultCashId,
         cashModeVal: cashModeVal,
         csrfToken: "{{ csrf_token() }}",
         routes: {
            store: "{{ route('am.assets.store') }}",
            update: @js(route('am.assets.update', ['id' => '__record_id__'])),
            addStock: @js(route('am.assets.add-stock', ['id' => '__record_id__'])),
            destroy: @js(route('am.assets.destroy', ['id' => '__record_id__'])),
            updateStatus: "{{ route('am.assets.update-status') }}",
            exportPdf: "{{ route('am.assets.export.pdf') }}",
            datatable: "{{ route('am.assets.datatable') }}"
         },
         formatInr: formatInr,
         syncBankHint: syncBankHint,
         populateAccountDropdown: populateAccountDropdown,
         syncPaymentStatusHint: syncPaymentStatusHint,
         deductAccountBalance: deductAccountBalance,
         refreshAllAccountDropdowns: refreshAllAccountDropdowns,
         syncVendorContact: syncVendorContact,
         submitAjax: submitAjax,
         getFilters: getFilters,
         syncFilterIndicator: syncFilterIndicator,
         reloadTable: function() {
            syncFilterIndicator();
            if (assetsTable) {
               assetsTable.ajax.reload(null, false);
            }
         }
      };
   })();

   jQuery(function($) {
      const page = window.AmAssetsPage;

      assetsTable = $('#am-assets-table').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: page.routes.datatable,
            data: function(requestData) {
               const filters = page.getFilters();
               requestData.condition_status = filters.condition_status;
               requestData.status = filters.status;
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

      const filterChangeSelectors = '#am-assets-condition-filter, #am-assets-status-filter';
      const pdfFilterMap = {
         condition_status: '#am-assets-condition-filter',
         status: '#am-assets-status-filter'
      };

      $('#customFilterMenu').on('click', function(e) {
         e.stopPropagation();
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(assetsTable);
         OmsTableUI.bindExcel(assetsTable);
         OmsTableUI.bindPdf(page.routes.exportPdf, pdfFilterMap);
         OmsTableUI.bindEdgeFilter({
            changeSelectors: filterChangeSelectors,
            onChange: () => page.reloadTable()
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
            const params = new URLSearchParams(page.getFilters());
            const query = params.toString();
            window.location.href = query ? `${page.routes.exportPdf}?${query}` : page.routes.exportPdf;
         });
         $('#customFilterToggleBtn').on('click', function(e) {
            e.stopPropagation();
            const $menu = $('#customFilterMenu');
            const isOpen = $menu.toggleClass('show').hasClass('show');
            $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
         });
         $(document).on('click', function(e) {
            if (!$(e.target).closest('.card-edge-filter-wrap').length) {
               $('#customFilterMenu').removeClass('show');
               $('#customFilterToggleBtn').attr('aria-expanded', 'false');
            }
         });
         $(filterChangeSelectors).on('change', function() {
            page.reloadTable();
         });
      }

      $('#am-assets-reset-filters').on('click', function(e) {
         e.stopPropagation();
         $('#am-assets-condition-filter, #am-assets-status-filter').val('');
         page.reloadTable();
      });

      page.syncFilterIndicator();

      $(document).on('change', '.am-asset-status-toggle', function() {
         const toggle = this;
         const scope = document.getElementById('am-assets-table').closest('.card-soft');
         const assetId = $(this).data('id');
         const status = $(this).is(':checked') ? 1 : 0;
         if (typeof formValidation !== 'undefined') {
            formValidation.clear(scope);
         }
         toggle.disabled = true;
         $.ajax({
            url: page.routes.updateStatus,
            type: 'POST',
            data: {
               id: assetId,
               status: status,
               _token: page.csrfToken
            },
            success: function(response) {
               if (typeof showAlert === 'function') showAlert('success', response.message);
               assetsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               toggle.checked = !status;
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(scope, xhr, 'Error updating asset status.');
               }
            },
            complete: function() {
               toggle.disabled = false;
            }
         });
      });
   });
</script>
@endsection