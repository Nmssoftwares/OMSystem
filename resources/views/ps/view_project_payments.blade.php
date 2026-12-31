@extends('shared.layouts.app')

@section('styles')
<style>
   .ps-pay-summary {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 0.75rem;
      margin-bottom: 1rem;
   }

   .ps-pay-stat {
      background: var(--bs-body-bg);
      border: 1px solid var(--bs-border-color-translucent);
      border-radius: 12px;
      padding: 0.85rem 1.1rem;
   }

   .ps-pay-stat-label {
      font-size: 0.78rem;
      font-weight: 600;
      color: var(--bs-secondary-color);
      display: block;
   }

   .ps-pay-stat-val {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--bs-emphasis-color);
      font-variant-numeric: tabular-nums;
   }

   .ps-project-info-box {
      background: var(--bs-tertiary-bg);
      border: 1px dashed var(--bs-border-color);
      border-radius: 10px;
      padding: 0.65rem 0.9rem;
      font-size: 0.8rem;
   }

   .ps-field-label {
      font-size: 0.73rem;
      font-weight: 700;
      color: #475569;
      margin-bottom: 3px;
      display: block;
   }

   [data-theme="dark"] .ps-field-label {
      color: #cbd5e1;
   }
</style>
@endsection

@section('content')
<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <!-- Top Header -->
         <header class="view-page-header shadow-sm mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
               <div class="d-flex align-items-center gap-2">
                  <h1 class="view-page-title mb-0">
                     <i class="bi bi-cash-coin text-success me-1" aria-hidden="true"></i>Project Payments &amp; Receipts
                  </h1>
               </div>

               <div class="d-flex flex-wrap align-items-center gap-2">
                  <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                     <div class="view-page-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="text" class="form-control" id="customTableSearch" placeholder="Search receipt, project or ref..." aria-label="Search payments">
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
                  </div>

                  <button type="button" class="btn view-page-action" id="openAddPaymentModalBtn" data-bs-toggle="modal" data-bs-target="#addPaymentModal" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                     <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Receive Payment
                  </button>
               </div>
            </div>
         </header>

         <!-- Company-Wide Summary Strip -->
         <div class="ps-pay-summary">
            <div class="ps-pay-stat">
               <span class="ps-pay-stat-label">Total Contract Value</span>
               <span class="ps-pay-stat-val" id="summaryTotalContract">₹{{ number_format((float) ($totalContract ?? 0), 2) }}</span>
            </div>
            <div class="ps-pay-stat">
               <span class="ps-pay-stat-label">Total Received (Clients)</span>
               <span class="ps-pay-stat-val text-success" id="summaryTotalReceived">₹{{ number_format((float) ($totalReceived ?? 0), 2) }}</span>
            </div>
            <div class="ps-pay-stat">
               <span class="ps-pay-stat-label">Pending Receivable</span>
               <span class="ps-pay-stat-val text-warning-emphasis" id="summaryTotalPending">₹{{ number_format((float) ($totalPending ?? 0), 2) }}</span>
            </div>
         </div>

         <!-- Receipts DataTable Card -->
         <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100 mb-0" id="projectPaymentsTable">
                  <thead>
                     <tr>
                        <th>Receipt / Ref</th>
                        <th>Project / Site</th>
                        <th>Date / Stage</th>
                        <th>Mode &amp; Account</th>
                        <th>Amount (₹)</th>
                        <th class="text-center">Action</th>
                     </tr>
                  </thead>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>

<!-- Add Payment Modal -->
<div class="modal fade" id="addPaymentModal" tabindex="-1" aria-labelledby="addPaymentModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow">
         <form id="addPaymentForm" novalidate>
            @csrf
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-cash-coin fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="addPaymentModalTitle">Receive Payment Against Project</h5>
                     <small class="text-muted">Record a client receipt and deposit into a company or cash account.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select name="project_id" id="project_id" class="form-select" required>
                           <option value="" {{ empty($selectedProjectId) ? 'selected' : '' }} disabled>Select Project / Site</option>
                           @foreach($projects as $proj)
                           @php
                           $projTitle = $proj['project_name'] . (!empty($proj['project_label']) ? ' (' . $proj['project_label'] . ')' : '');
                           $inactiveTag = (int) $proj['status'] === 0 ? ' [Inactive]' : '';
                           @endphp
                           <option value="{{ $proj['id'] }}" @selected((int) ($selectedProjectId ?? 0)===(int) $proj['id'])>
                              {{ $projTitle . $inactiveTag }}
                           </option>
                           @endforeach
                        </select>
                        <label for="project_id" class="form-label-joint">Project / Site*</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="project_id_error"></small>
                  </div>

                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="date" class="form-control no-type-date" id="payment_date" name="payment_date" value="{{ date('Y-m-d') }}" placeholder=" " required>
                        <label for="payment_date" class="form-label-joint">Payment Date*</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="payment_date_error"></small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" step="0.01" min="0.01" class="form-control" id="amount" name="amount" placeholder=" " required>
                        <label for="amount" class="form-label-joint">Amount Received (₹)*</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="amount_error"></small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select name="payment_mode" id="payment_mode" class="form-select" required>
                           <option value="Bank Transfer" selected>Bank Transfer (NEFT/RTGS/IMPS)</option>
                           <option value="UPI">UPI</option>
                           <option value="Cheque">Cheque</option>
                           <option value="Cash">Cash</option>
                           <option value="Other">Other</option>
                        </select>
                        <label for="payment_mode" class="form-label-joint">Payment Mode*</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="payment_mode_error"></small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select name="company_account_id" id="company_account_id" class="form-select" required>
                           <option value="">Select Account</option>
                        </select>
                        <label for="company_account_id" class="form-label-joint">Deposit To Company Account*</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="company_account_id_error"></small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select name="payment_type" id="payment_type" class="form-select">
                           <option value="" selected>None (Optional)</option>
                           <option value="Advance">Advance / Mobilization</option>
                           <option value="Running Bill">Running Bill (RA)</option>
                           <option value="Milestone">Milestone / Stage</option>
                           <option value="Final">Final Settlement</option>
                           <option value="Other">Other</option>
                        </select>
                        <label for="payment_type" class="form-label-joint">Payment Stage / Type</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="payment_type_error"></small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" id="reference_no" name="reference_no" placeholder=" ">
                        <label for="reference_no" class="form-label-joint">UTR / Cheque / Ref No.</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="reference_no_error"></small>
                  </div>

                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control text-uppercase" id="receipt_no" name="receipt_no" placeholder=" ">
                        <label for="receipt_no" class="form-label-joint">Receipt No. (Auto if blank)</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="receipt_no_error"></small>
                  </div>

                  <div class="col-md-12">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" id="remarks" name="remarks" placeholder=" ">
                        <label for="remarks" class="form-label-joint">Remarks / Bill Details</label>
                     </div>
                     <small class="text-danger error d-block mt-1" id="remarks_error"></small>
                  </div>
               </div>

               <!-- Selected Project Live Balance Box -->
               <div class="ps-project-info-box mt-3 d-none" id="selectedProjectInfo">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                     <div>
                        <span class="text-muted">Owner:</span>
                        <strong id="projInfoOwner">NA</strong>
                     </div>
                     <div>
                        <span class="text-muted">Contract Value:</span>
                        <strong id="projInfoContract">Not Set</strong>
                     </div>
                     <div>
                        <span class="text-muted">Received So Far:</span>
                        <strong class="text-success" id="projInfoReceived">₹0.00</strong>
                     </div>
                     <div>
                        <span class="text-muted">Pending Balance:</span>
                        <strong class="text-primary" id="projInfoPending">-</strong>
                     </div>
                  </div>
               </div>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn" id="savePaymentBtn" style="background-color: #334e68; color: #fff; border: none; font-weight: 600;">Save Receipt</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- Edit Payment Modal -->
<div class="modal fade" id="editPaymentModal" tabindex="-1" aria-labelledby="editPaymentModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow">
         <form id="editPaymentForm" novalidate>
            @csrf
            @method('PUT')
            <input type="hidden" id="edit_payment_id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-cash-coin fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="editPaymentModalTitle">Edit Project Payment</h5>
                     <small class="text-muted">Update receipt amount, mode, account, or stage details.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select name="project_id" id="edit_project_id" class="form-select" required>
                           @foreach($projects as $proj)
                           <option value="{{ $proj['id'] }}">{{ $proj['project_name'] }}</option>
                           @endforeach
                        </select>
                        <label for="edit_project_id" class="form-label-joint">Project / Site*</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="date" class="form-control" id="edit_payment_date" name="payment_date" placeholder=" " required>
                        <label for="edit_payment_date" class="form-label-joint">Payment Date*</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" step="0.01" min="0.01" class="form-control" id="edit_amount" name="amount" placeholder=" " required>
                        <label for="edit_amount" class="form-label-joint">Amount (₹)*</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select name="payment_mode" id="edit_payment_mode" class="form-select" required>
                           <option value="Bank Transfer">Bank Transfer (NEFT/RTGS/IMPS)</option>
                           <option value="UPI">UPI</option>
                           <option value="Cheque">Cheque</option>
                           <option value="Cash">Cash</option>
                           <option value="Other">Other</option>
                        </select>
                        <label for="edit_payment_mode" class="form-label-joint">Payment Mode*</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select name="company_account_id" id="edit_company_account_id" class="form-select" required>
                           <option value="">Select Account</option>
                        </select>
                        <label for="edit_company_account_id" class="form-label-joint">Deposit Account*</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select name="payment_type" id="edit_payment_type" class="form-select">
                           <option value="">None</option>
                           <option value="Advance">Advance / Mobilization</option>
                           <option value="Running Bill">Running Bill (RA)</option>
                           <option value="Milestone">Milestone / Stage</option>
                           <option value="Final">Final Settlement</option>
                           <option value="Other">Other</option>
                        </select>
                        <label for="edit_payment_type" class="form-label-joint">Payment Stage</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" id="edit_reference_no" name="reference_no" placeholder=" ">
                        <label for="edit_reference_no" class="form-label-joint">Reference No.</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control text-uppercase" id="edit_receipt_no" name="receipt_no" placeholder=" ">
                        <label for="edit_receipt_no" class="form-label-joint">Receipt No.</label>
                     </div>
                  </div>
                  <div class="col-md-12">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" id="edit_remarks" name="remarks" placeholder=" ">
                        <label for="edit_remarks" class="form-label-joint">Remarks</label>
                     </div>
                  </div>
               </div>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn" id="updatePaymentBtn" style="background-color: #334e68; color: #fff; border: none; font-weight: 600;">Update Receipt</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- Delete Payment Modal -->
<div class="modal fade" id="deletePaymentModal" tabindex="-1" aria-labelledby="deletePaymentModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="deletePaymentModalTitle">Delete Receipt?</h5>
                  <small class="text-muted">This action cannot be undone.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <p class="text-muted mb-0">This payment entry will be removed and account balance adjusted.</p>
            <input type="hidden" id="delete_payment_id">
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmDeletePaymentBtn">Yes, Delete</button>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
@php
$metaPayload = isset($projectsMeta)
? $projectsMeta
: collect($projects ?? [])->keyBy('id');

$accountsPayload = collect($accounts ?? [])->map(function ($acc) {
$isCash = (bool) $acc->is_system_default || (int) $acc->account_type === \App\Models\BaCompanyAccount::TYPE_CASH;
return [
'id' => (int) $acc->id,
'bank_name' => $acc->bank_name,
'account_number' => $acc->account_number,
'current_balance' => (float) $acc->current_balance,
'is_default' => (bool) $acc->is_default,
'is_system_default' => (bool) $acc->is_system_default,
'is_cash_account' => $isCash,
];
})->values();
@endphp

<div id="projectsMetaHolder"
   data-meta="{{ json_encode($metaPayload) }}"
   data-accounts="{{ json_encode($accountsPayload) }}"
   data-default-cash-id="{{ (int) ($defaultCashAccountId ?? 0) }}"
   data-selected-project="{{ (int) ($selectedProjectId ?? 0) }}"
   data-pdf-url="{{ route('ps.project-payments.export.pdf') }}"
   class="d-none"></div>

<script>
   const metaHolderEl = document.getElementById('projectsMetaHolder');
   const projectsMetaMap = JSON.parse((metaHolderEl && metaHolderEl.dataset.meta) ? metaHolderEl.dataset.meta : '{}');
   const allCompanyAccounts = JSON.parse((metaHolderEl && metaHolderEl.dataset.accounts) ? metaHolderEl.dataset.accounts : '[]');
   const defaultCashAccountId = Number((metaHolderEl && metaHolderEl.dataset.defaultCashId) ? metaHolderEl.dataset.defaultCashId : 0);
   const preselectedProjectId = Number((metaHolderEl && metaHolderEl.dataset.selectedProject) ? metaHolderEl.dataset.selectedProject : 0);
   const basePdfUrl = (metaHolderEl && metaHolderEl.dataset.pdfUrl) ? metaHolderEl.dataset.pdfUrl : '';
   let paymentsTable;

   function formatRupee(val) {
      const num = Number(val || 0);
      return '₹' + num.toLocaleString('en-IN', {
         minimumFractionDigits: 2,
         maximumFractionDigits: 2
      });
   }

   function populateAccountDropdown($select, paymentMode, preferredAccountId = null, autoSelectDefault = true) {
      const isCashMode = String(paymentMode || '').trim() === 'Cash';
      const filtered = allCompanyAccounts.filter(function(acc) {
         return isCashMode ? true : !acc.is_cash_account;
      });

      $select.empty();
      $select.append('<option value="">Select Account</option>');

      filtered.forEach(function(acc) {
         const badge = acc.is_cash_account ? ' [Default Cash]' : (acc.is_default ? ' [Default]' : '');
         const text = `${acc.bank_name} - ${acc.account_number}${badge} (${formatRupee(acc.current_balance)})`;
         $select.append($('<option>', {
            value: acc.id,
            text: text
         }));
      });

      let chosenId = '';
      if (preferredAccountId && filtered.some(acc => Number(acc.id) === Number(preferredAccountId))) {
         chosenId = String(preferredAccountId);
      } else if (autoSelectDefault) {
         if (isCashMode) {
            const cashAcc = filtered.find(acc => acc.is_cash_account || Number(acc.id) === defaultCashAccountId);
            if (cashAcc) chosenId = String(cashAcc.id);
         } else {
            const defBankAcc = filtered.find(acc => acc.is_default) || filtered[0];
            if (defBankAcc) chosenId = String(defBankAcc.id);
         }
      }

      $select.val(chosenId);
   }

   function renderSelectedProjectSummary() {
      const pid = $('#project_id').val();
      const box = $('#selectedProjectInfo');
      if (!pid || !projectsMetaMap[pid]) {
         box.addClass('d-none');
         return;
      }
      const meta = projectsMetaMap[pid];
      $('#projInfoOwner').text(meta.owner_name || 'NA');
      $('#projInfoContract').text(meta.contract_value !== null ? formatRupee(meta.contract_value) : 'Not Set');
      $('#projInfoReceived').text(formatRupee(meta.received_amount));
      $('#projInfoPending').text(meta.pending_balance !== null ? formatRupee(meta.pending_balance) : '-');
      box.removeClass('d-none');
   }

   function refreshSummaryStrip(json) {
      if (!json || !json.summary) return;
      if (json.summary.total_contract !== undefined) {
         $('#summaryTotalContract').text('₹' + json.summary.total_contract);
      }
      if (json.summary.total_received !== undefined) {
         $('#summaryTotalReceived').text('₹' + json.summary.total_received);
      }
      if (json.summary.total_pending !== undefined) {
         $('#summaryTotalPending').text('₹' + json.summary.total_pending);
      }
   }

   $(document).ready(function() {
      renderSelectedProjectSummary();
      populateAccountDropdown($('#company_account_id'), $('#payment_mode').val(), null, true);

      if (preselectedProjectId > 0) {
         $('#project_id').val(String(preselectedProjectId));
         renderSelectedProjectSummary();
         $('#addPaymentModal').modal('show');
      }

      $('#payment_mode').on('change', function() {
         populateAccountDropdown($('#company_account_id'), $(this).val(), null, true);
      });

      $('#edit_payment_mode').on('change', function() {
         populateAccountDropdown($('#edit_company_account_id'), $(this).val(), $('#edit_company_account_id').val(), true);
      });

      $('#project_id').on('change', function() {
         renderSelectedProjectSummary();
         if (paymentsTable) {
            paymentsTable.ajax.reload();
         }
      });

      paymentsTable = $('#projectPaymentsTable').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('ps.project-payments.datatable') }}",
            data: function(d) {
               d.project_id = $('#project_id').val();
            }
         },
         drawCallback: function(settings) {
            refreshSummaryStrip(settings.json);
         },
         dom: 'Bfrtip',
         buttons: [{
            extend: 'excel',
            text: 'Excel',
            className: 'buttons-excel dt-button',
            exportOptions: {
               columns: [0, 1, 2, 3, 4],
               format: {
                  body: function(data) {
                     return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }],
         columns: [{
               data: 'receipt_col',
               name: 'receipt_no'
            },
            {
               data: 'project_col',
               name: 'project_id'
            },
            {
               data: 'date_col',
               name: 'payment_date'
            },
            {
               data: 'account_col',
               name: 'payment_mode'
            },
            {
               data: 'amount_col',
               name: 'amount'
            },
            {
               data: 'action',
               name: 'action',
               orderable: false,
               searchable: false,
               className: 'text-center'
            }
         ]
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(paymentsTable);
         OmsTableUI.bindExcel(paymentsTable);
         if (typeof OmsTableUI.bindPdf === 'function' && basePdfUrl) {
            OmsTableUI.bindPdf(basePdfUrl);
         }
      } else {
         let searchTimer;
         $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => paymentsTable.search(val).draw(), 250);
         });
         $('#customExcelBtn').on('click', function() {
            paymentsTable.button('.buttons-excel').trigger();
         });
      }

      $('#customPdfBtn').on('click', function() {
         if (!basePdfUrl) return;
         const pid = $('#project_id').val();
         const url = pid ? (basePdfUrl + '?project_id=' + encodeURIComponent(pid)) : basePdfUrl;
         window.location.href = url;
      });

      $('#openAddPaymentModalBtn').on('click', function() {
         const form = document.getElementById('addPaymentForm');
         if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
            formValidation.clear(form);
         }
         $('#addPaymentForm .error').html('');
         $('#addPaymentForm .form-control, #addPaymentForm .form-select').removeClass('is-invalid');
         $('#payment_mode').val('Bank Transfer');
         populateAccountDropdown($('#company_account_id'), 'Bank Transfer', null, true);
         renderSelectedProjectSummary();
      });

      // Store Payment
      $('#addPaymentForm').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (typeof formValidation !== 'undefined' && !formValidation.validate(form)) return;

         const btn = $('#savePaymentBtn');
         btn.prop('disabled', true).text('Saving...');

         $.ajax({
            url: "{{ route('ps.project-payments.store') }}",
            type: "POST",
            data: $(form).serialize(),
            headers: {
               'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
               btn.prop('disabled', false).text('Save Receipt');
               if (response.status === 'success') {
                  $('#addPaymentModal').modal('hide');
                  if (typeof showAlert === 'function') {
                     showAlert('success', response.message);
                     if (response.warning) {
                        showAlert('warning', response.warning);
                     }
                  }
                  const currentProj = $('#project_id').val();
                  const addedAmt = Number($('#amount').val() || 0);
                  const usedAccId = Number($('#company_account_id').val() || 0);
                  if (usedAccId > 0) {
                     const targetAcc = allCompanyAccounts.find(acc => Number(acc.id) === usedAccId);
                     if (targetAcc) {
                        targetAcc.current_balance = Number(targetAcc.current_balance || 0) + addedAmt;
                        populateAccountDropdown($('#company_account_id'), $('#payment_mode').val(), usedAccId, false);
                     }
                  }
                  if (currentProj && projectsMetaMap[currentProj]) {
                     projectsMetaMap[currentProj].received_amount = Number(projectsMetaMap[currentProj].received_amount || 0) + addedAmt;
                     if (projectsMetaMap[currentProj].contract_value !== null) {
                        projectsMetaMap[currentProj].pending_balance = Math.max(0, Number(projectsMetaMap[currentProj].contract_value) - projectsMetaMap[currentProj].received_amount);
                     }
                     renderSelectedProjectSummary();
                  }
                  $('#amount, #reference_no, #receipt_no, #remarks').val('');
                  paymentsTable.ajax.reload(null, false);
               } else if (typeof formValidation !== 'undefined') {
                  formValidation.formError(form, response.message || 'Could not save payment.');
               }
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Save Receipt');
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(form, xhr, 'Error saving payment.');
               }
            }
         });
      });

      // Open Edit Modal
      $(document).on('click', '.editPaymentBtn', function() {
         const modalEl = document.getElementById('editPaymentModal');
         if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
            formValidation.clear(modalEl);
         }
         const raw = $(this).attr('data-payment');
         if (!raw) return;
         const p = JSON.parse(raw);

         const modeVal = p.payment_mode || 'Bank Transfer';
         $('#edit_payment_id').val(p.id);
         $('#edit_project_id').val(p.project_id);
         $('#edit_payment_date').val(p.payment_date);
         $('#edit_amount').val(p.amount);
         $('#edit_payment_mode').val(modeVal);
         populateAccountDropdown($('#edit_company_account_id'), modeVal, p.company_account_id || '', true);
         $('#edit_payment_type').val(p.payment_type || '');
         $('#edit_reference_no').val(p.reference_no || '');
         $('#edit_receipt_no').val(p.receipt_no || '');
         $('#edit_remarks').val(p.remarks || '');
         $('#editPaymentModal').modal('show');
      });

      // Submit Edit Modal
      $('#editPaymentForm').on('submit', function(e) {
         e.preventDefault();
         const modalEl = document.getElementById('editPaymentModal');
         const id = $('#edit_payment_id').val();
         const btn = $('#updatePaymentBtn');
         btn.prop('disabled', true).text('Updating...');

         $.ajax({
            url: "{{ url('ps/project-payments/update') }}/" + id,
            type: "POST",
            data: $(this).serialize(),
            headers: {
               'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(response) {
               btn.prop('disabled', false).text('Update Receipt');
               $('#editPaymentModal').modal('hide');
               if (typeof showAlert === 'function') {
                  showAlert('success', response.message);
                  if (response.warning) {
                     showAlert('warning', response.warning);
                  }
               }
               paymentsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Update Receipt');
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(modalEl, xhr, 'Error updating payment.');
               }
            }
         });
      });

      // Open Delete Modal
      $(document).on('click', '.deletePaymentBtn', function() {
         const modalEl = document.getElementById('deletePaymentModal');
         if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
            formValidation.clear(modalEl);
         }
         $('#delete_payment_id').val($(this).data('id'));
         $('#confirmDeletePaymentBtn').prop('disabled', false).text('Yes, Delete');
         $('#deletePaymentModal').modal('show');
      });

      // Confirm Delete
      $('#confirmDeletePaymentBtn').on('click', function() {
         const modalEl = document.getElementById('deletePaymentModal');
         const id = $('#delete_payment_id').val();
         const btn = $(this);
         btn.prop('disabled', true).text('Deleting...');

         $.ajax({
            url: "{{ url('ps/project-payments/delete') }}/" + id,
            type: "POST",
            data: {
               _method: 'DELETE',
               _token: "{{ csrf_token() }}"
            },
            success: function(response) {
               btn.prop('disabled', false).text('Yes, Delete');
               $('#deletePaymentModal').modal('hide');
               if (typeof showAlert === 'function') {
                  showAlert('success', response.message);
               }
               paymentsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Yes, Delete');
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(modalEl, xhr, 'Error deleting payment.');
               }
            }
         });
      });
   });
</script>
@endsection