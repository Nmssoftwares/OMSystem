@extends('am.layouts.app')

@section('content')
<style>
   #am-vendors-table_wrapper .dt-buttons,
   #am-vendors-table_wrapper .dataTables_filter {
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
            <h1 class="view-page-title mb-0">
               <i class="bi bi-building-gear text-primary me-1" aria-hidden="true"></i>Vendors (Purchase &amp; Repair)
            </h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
               <div class="view-page-tools" data-am-table-toolbar>
                  <x-am.table-filter id="am-vendors-filter" label="Filter Vendors">
                     <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                        <span class="small fw-bold text-dark">Filter Vendors</span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="am-vendors-reset-filters" style="font-size: 0.75rem;">
                           <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                        </button>
                     </div>
                     <label class="form-label small fw-semibold text-muted mb-1" for="am-vendors-type-filter">Filter by Type</label>
                     <select class="form-select form-select-sm mb-2" id="am-vendors-type-filter" data-am-report-filter="vendor_type">
                        <option value="">All Types</option>
                        @foreach($vendorTypes ?? [] as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                     </select>
                     <label class="form-label small fw-semibold text-muted mb-1" for="am-vendors-status-filter">Filter by Status</label>
                     <select class="form-select form-select-sm" id="am-vendors-status-filter" data-am-report-filter="status">
                        <option value="">All Statuses</option>
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                     </select>
                  </x-am.table-filter>
               </div>
               <button type="button" class="btn view-page-action" id="am-open-add-vendor-btn">
                  <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Vendor
               </button>
            </div>
         </header>

         <div class="card-soft datatable-card shadow-sm position-relative">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100" id="am-vendors-table">
                  <thead>
                     <tr>
                        <th>Vendor</th>
                        <th>Type</th>
                        <th>Contact</th>
                        <th class="text-end">Balance Due</th>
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

<!-- Add / Edit Vendor Modal -->
<div class="modal fade" id="am-vendor-modal" tabindex="-1" aria-labelledby="am-vendor-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="am-vendor-form" novalidate>
            @csrf
            <input type="hidden" id="am-vendor-method" name="_method" value="POST">
            <input type="hidden" id="am-vendor-id">

            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-shop fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="am-vendor-modal-title">Add Vendor</h5>
                     <small class="text-muted">Manage supplier or repair workshop details.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
               <!-- Section 1: Basic Information -->
               <div class="small fw-bold text-uppercase text-muted mb-2">Basic Information</div>
               <div class="row g-3 mb-3">
                  <div class="col-md-5">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="vendor_name" id="am-vendor-name" maxlength="150" placeholder=" " required>
                        <label for="am-vendor-name" class="form-label-joint">Vendor / Shop Name*</label>
                     </div>
                  </div>
                  <div class="col-md-3">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="vendor_code" id="am-vendor-code" maxlength="60" placeholder=" ">
                        <label for="am-vendor-code" class="form-label-joint">Vendor Code</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="vendor_type" id="am-vendor-type" required>
                           @foreach($vendorTypes ?? [] as $key => $label)
                           <option value="{{ $key }}">{{ $label }}</option>
                           @endforeach
                        </select>
                        <label for="am-vendor-type" class="form-label-joint">Vendor Type*</label>
                     </div>
                  </div>
               </div>

               <!-- Section 2: Contact Details -->
               <div class="small fw-bold text-uppercase text-muted mb-2">Contact Details</div>
               <div class="row g-3 mb-3">
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="contact_person" id="am-vendor-contact-person" maxlength="120" placeholder=" ">
                        <label for="am-vendor-contact-person" class="form-label-joint">Contact Person</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="phone" id="am-vendor-phone" maxlength="50" placeholder=" ">
                        <label for="am-vendor-phone" class="form-label-joint">Phone</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="email" class="form-control" name="email" id="am-vendor-email" maxlength="150" placeholder=" ">
                        <label for="am-vendor-email" class="form-label-joint">Email</label>
                     </div>
                  </div>
               </div>

               <!-- Section 3: Location & Status -->
               <div class="small fw-bold text-uppercase text-muted mb-2">Location &amp; Status</div>
               <div class="row g-3">
                  <div class="col-md-8">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="address" id="am-vendor-address" maxlength="500" placeholder=" ">
                        <label for="am-vendor-address" class="form-label-joint">Address</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="status" id="am-vendor-status" required>
                           <option value="1" selected>Active</option>
                           <option value="0">Inactive</option>
                        </select>
                        <label for="am-vendor-status" class="form-label-joint">Status*</label>
                     </div>
                  </div>
                  <div class="col-12">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="notes" id="am-vendor-notes" maxlength="1000" placeholder=" ">
                        <label for="am-vendor-notes" class="form-label-joint">Notes</label>
                     </div>
                  </div>
               </div>
            </div>

            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn btn-primary" id="am-save-vendor-btn" style="background-color: #1d3557; color: #fff;">Save Vendor</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- Vendor Ledger Modal -->
<div class="modal fade" id="am-vendor-ledger-modal" tabindex="-1" aria-labelledby="am-vendor-ledger-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-journal-text fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="am-vendor-ledger-modal-title">
                     Vendor Ledger — <span id="am-khata-vendor-name">Vendor</span>
                  </h5>
                  <small class="text-muted" id="am-khata-vendor-meta"></small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>

         <div class="modal-body p-3 p-md-4">
            <!-- Internal Switch Tabs (No Second Modal) -->
            <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 border mb-4 gap-1" id="am-ledger-inner-tabs" role="tablist">
               <li class="nav-item" role="presentation">
                  <button class="nav-link active fw-semibold" id="am-tab-overview-btn" data-bs-toggle="pill" data-bs-target="#am-pane-overview" type="button" role="tab">
                     <i class="bi bi-pie-chart me-1" aria-hidden="true"></i>Overview
                  </button>
               </li>
               <li class="nav-item" role="presentation">
                  <button class="nav-link fw-semibold" id="am-tab-bills-btn" data-bs-toggle="pill" data-bs-target="#am-pane-bills" type="button" role="tab">
                     <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>Bills (<span id="am-bills-count-badge">0</span>)
                  </button>
               </li>
               <li class="nav-item" role="presentation">
                  <button class="nav-link fw-semibold" id="am-tab-payments-btn" data-bs-toggle="pill" data-bs-target="#am-pane-payments" type="button" role="tab">
                     <i class="bi bi-clock-history me-1" aria-hidden="true"></i>Payments (<span id="am-payments-count-badge">0</span>)
                  </button>
               </li>
               <li class="nav-item" role="presentation">
                  <button class="nav-link fw-semibold" id="am-tab-add-payment-btn" data-bs-toggle="pill" data-bs-target="#am-pane-add-payment" type="button" role="tab">
                     <i class="bi bi-cash-coin me-1" aria-hidden="true"></i>Record Payment
                  </button>
               </li>
            </ul>

            <div class="tab-content">
               <!-- 1. Overview Tab -->
               <div class="tab-pane fade show active" id="am-pane-overview" role="tabpanel">
                  <div class="row g-3">
                     <div class="col-md-4">
                        <div class="p-3 rounded-3 border bg-light h-100">
                           <div class="small fw-semibold text-muted text-uppercase mb-1">Total Billed</div>
                           <div class="fs-4 fw-bold text-dark" id="am-khata-total-billed">&#8377;0.00</div>
                           <div class="small text-muted">Purchases, returns &amp; completed repairs</div>
                        </div>
                     </div>

                     <div class="col-md-4">
                        <div class="p-3 rounded-3 border border-success-subtle bg-success-subtle bg-opacity-25 h-100">
                           <div class="small fw-semibold text-success text-uppercase mb-1">Total Paid</div>
                           <div class="fs-4 fw-bold text-success" id="am-khata-total-paid">&#8377;0.00</div>
                           <div class="small text-muted">Payments recorded to date</div>
                        </div>
                     </div>

                     <div class="col-md-4">
                        <div class="p-3 rounded-3 border border-danger-subtle bg-danger-subtle bg-opacity-10 h-100">
                           <div class="small fw-semibold text-danger text-uppercase mb-1">Balance Due</div>
                           <div class="fs-4 fw-bold text-danger" id="am-khata-balance-due">&#8377;0.00</div>
                           <div class="small text-muted">Pending / credit balance</div>
                        </div>
                     </div>
                  </div>
               </div>

               <!-- 2. Bills Tab -->
               <div class="tab-pane fade" id="am-pane-bills" role="tabpanel">
                  <div class="table-responsive border rounded-3" style="max-height: 320px;">
                     <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                           <tr>
                              <th class="ps-3">Date / Type</th>
                              <th>Invoice / Asset</th>
                              <th class="text-end pe-3">Bill Amount</th>
                           </tr>
                        </thead>
                        <tbody id="am-khata-bills-tbody">
                           <tr>
                              <td colspan="3" class="text-center text-muted py-4">No bills recorded.</td>
                           </tr>
                        </tbody>
                     </table>
                  </div>
               </div>

               <!-- 3. Payments Tab -->
               <div class="tab-pane fade" id="am-pane-payments" role="tabpanel">
                  <div class="table-responsive border rounded-3" style="max-height: 320px;">
                     <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light sticky-top">
                           <tr>
                              <th class="ps-3">Date / Mode / Account</th>
                              <th>Ref / Notes</th>
                              <th class="text-end pe-3">Paid Amount</th>
                           </tr>
                        </thead>
                        <tbody id="am-khata-payments-tbody">
                           <tr>
                              <td colspan="3" class="text-center text-muted py-4">No payments recorded.</td>
                           </tr>
                        </tbody>
                     </table>
                  </div>
               </div>

               <!-- 4. Record Payment Tab -->
               <div class="tab-pane fade" id="am-pane-add-payment" role="tabpanel">
                  <form id="am-vendor-payment-form" method="POST" class="row g-3" novalidate>
                     @csrf
                     <input type="hidden" name="vendor_id" id="am-khata-vendor-id">

                     <!-- 1. Against Specific Bill -->
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <select name="asset_transaction_id" id="am-payment-bill-id" class="form-select"></select>
                           <label for="am-payment-bill-id" class="form-label-joint">Against Specific Bill (Optional)</label>
                        </div>
                     </div>

                     <!-- 2. Company Account (First) -->
                     <div class="col-md-6">
                        <div class="input-floating-wrap">
                           <select name="bank_account_id" id="am-payment-bank-account-id" class="form-select" required>
                              @foreach($bankAccounts ?? [] as $acc)
                              @php
                              $accNoStr = (string) $acc->account_number;
                              $lastFour = strlen($accNoStr) > 4 ? substr($accNoStr, -4) : $accNoStr;
                              $isCash = (bool) $acc->is_system_default || (int) $acc->account_type === \App\Models\BaCompanyAccount::TYPE_CASH;
                              @endphp
                              <option value="{{ $acc->id }}"
                                 data-balance="{{ number_format((float) $acc->current_balance, 2, '.', '') }}"
                                 data-type="{{ $acc->account_type ?? '' }}"
                                 data-is-cash="{{ $isCash ? '1' : '0' }}">
                                 {{ $acc->bank_name }} ({{ $lastFour }}){{ $isCash ? ' [Default Cash]' : ($acc->is_default ? ' [Default]' : '') }} — &#8377;{{ number_format((float) $acc->current_balance, 2) }}
                              </option>
                              @endforeach
                           </select>
                           <label for="am-payment-bank-account-id" class="form-label-joint">Company Account (Cash / Bank)*</label>
                        </div>
                        <div class="small text-muted mt-1" id="am-payment-bank-balance-hint">
                           Select an account to see available balance &amp; payment modes.
                        </div>
                     </div>

                     <!-- 3. Amount -->
                     <div class="col-sm-12">
                        <div class="d-flex justify-content-start mb-1">
                           <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-fill-full-due-btn">
                              Fill Due
                           </button>
                        </div>
                     </div>

                     <div class="col-sm-6">
                        <div class="input-floating-wrap">
                           <input type="number" name="amount" id="am-payment-amount" class="form-control" min="0.01" max="999999999.99" step="0.01" placeholder=" " required>
                           <label for="am-payment-amount" class="form-label-joint">Amount (&#8377;)*</label>
                        </div>
                     </div>

                     <!-- 4. Payment Mode (Synced after Account selection) -->
                     <div class="col-sm-6">
                        <div class="input-floating-wrap">
                           <select name="payment_mode" id="am-payment-mode" class="form-select" required>
                              @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                              <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                              @endforeach
                           </select>
                           <label for="am-payment-mode" class="form-label-joint">Payment Mode*</label>
                        </div>
                     </div>

                     <!-- 5. Payment Date -->
                     <div class="col-sm-6">
                        <div class="input-floating-wrap">
                           <input type="date" name="payment_date" id="am-payment-date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" placeholder=" " required>
                           <label for="am-payment-date" class="form-label-joint">Payment Date*</label>
                        </div>
                     </div>

                     <!-- 6. Reference No (Hidden for Cash mode) -->
                     <div class="col-sm-6" id="am-payment-ref-wrap">
                        <div class="input-floating-wrap">
                           <input type="text" name="reference_no" id="am-payment-ref" class="form-control" maxlength="120" placeholder=" ">
                           <label for="am-payment-ref" class="form-label-joint">Transaction / Reference No.</label>
                        </div>
                     </div>

                     <!-- 7. Notes -->
                     <div class="col-12">
                        <div class="input-floating-wrap">
                           <input type="text" name="notes" id="am-payment-notes" class="form-control" maxlength="500" placeholder=" ">
                           <label for="am-payment-notes" class="form-label-joint">Notes / Remarks</label>
                        </div>
                     </div>

                     <div class="col-12 d-flex justify-content-end">
                        <button type="submit" class="btn btn-success" id="am-save-payment-btn">Save Payment</button>
                     </div>
                  </form>
               </div>
            </div>
         </div>

         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Close</button>
         </div>
      </div>
   </div>
</div>

<!-- Revert Payment Confirmation Modal -->
<div class="modal fade" id="am-revert-payment-modal" tabindex="-1" aria-labelledby="am-revert-payment-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-arrow-counterclockwise fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="am-revert-payment-modal-title">Revert Payment?</h5>
                  <small class="text-muted">Bank/cash ledger will be credited back.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <p class="mb-3">Are you sure you want to revert this payment of <strong class="text-danger" id="am-revert-payment-amount">&#8377;0.00</strong>?</p>
            <div class="small bg-light border rounded-3 p-3">
               <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Date</span>
                  <span class="fw-semibold" id="am-revert-payment-date">-</span>
               </div>
               <div class="d-flex justify-content-between mb-1">
                  <span class="text-muted">Mode</span>
                  <span class="fw-semibold" id="am-revert-payment-mode">-</span>
               </div>
               <div class="d-flex justify-content-between">
                  <span class="text-muted">Account</span>
                  <span class="fw-semibold" id="am-revert-payment-bank">None (Cash / Outside Bank)</span>
               </div>
            </div>
            <input type="hidden" id="am-revert-payment-id">
            <input type="hidden" id="am-revert-payment-vendor-id">
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger" id="am-confirm-revert-payment-btn">
               <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Confirm Revert
            </button>
         </div>
      </div>
   </div>
</div>

<!-- Delete / Archive Vendor Modal -->
<div class="modal fade" id="am-delete-vendor-modal" tabindex="-1" aria-labelledby="am-delete-vendor-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="am-delete-vendor-modal-title">Delete Vendor?</h5>
                  <small class="text-muted">Past bills and ledger records remain intact.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <p class="mb-2">Are you sure you want to delete <strong id="am-delete-vendor-name">this vendor</strong>?</p>
            <div class="small text-muted bg-light p-2 rounded border">
               If this vendor has any purchase bills, repair records, or ledger payments, the vendor will be safely archived and past records will stay intact.
            </div>
            <input type="hidden" id="am-delete-vendor-id">
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger" id="am-confirm-delete-vendor-btn">Yes, Delete</button>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
<script>
   $(function() {
      const csrfToken = "{{ csrf_token() }}";
      const CASH_MODE_VAL = "{{ (int) \App\Models\AmVendorPayment::MODE_CASH }}";
      const TYPE_PURCHASE = 1;
      const TYPE_PURCHASE_RETURN = 2;
      const TYPE_REPAIR = 3;

      const filterSelectors = [
         '#am-vendors-type-filter',
         '#am-vendors-status-filter'
      ];

      function syncVendorsFilterIndicator() {
         let activeCount = 0;

         filterSelectors.forEach(function(selector) {
            const $el = $(selector);
            const val = $el.val();
            if (val !== null && String(val).trim() !== '') {
               activeCount++;
               $el.addClass('border-primary');
            } else {
               $el.removeClass('border-primary');
            }
         });

         const $wrap = $('#am-vendors-filter').closest('.card-edge-filter-wrap');
         const $btn = $wrap.find('.card-edge-filter-btn').first();
         if (!$btn.length) return;

         let $badge = $btn.find('.filter-active-badge');
         if (!$badge.length) {
            $badge = $('<span class="filter-active-badge" id="vendorsFilterActiveCount">0</span>');
            $btn.append($badge);
         }

         const $resetBtn = $('#am-vendors-reset-filters');

         if (activeCount > 0) {
            $btn.addClass('has-active-filters').attr('title', `Filter Vendors (${activeCount} active)`);
            $badge.text(activeCount);
            $resetBtn.removeClass('d-none');
         } else {
            $btn.removeClass('has-active-filters').attr('title', 'Filter Vendors');
            $badge.text('0');
            $resetBtn.addClass('d-none');
         }
      }

      const vendorModal = new bootstrap.Modal(document.getElementById('am-vendor-modal'));
      const deleteModal = new bootstrap.Modal(document.getElementById('am-delete-vendor-modal'));
      const ledgerModal = new bootstrap.Modal(document.getElementById('am-vendor-ledger-modal'));
      const revertPaymentModal = new bootstrap.Modal(document.getElementById('am-revert-payment-modal'));
      let activeLedgerVendorId = null;
      let activeLedgerVendorName = 'Vendor';
      let currentBalanceDue = 0;

      function formatMoney(val) {
         const num = Number(val || 0);
         const sign = num < 0 ? '-' : '';
         return sign + '&#8377;' + Math.abs(num).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
         });
      }

      function escapeHtml(text) {
         return String(text ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
      }

      function syncPaymentModeByAccount() {
         const $accOpt = $('#am-payment-bank-account-id').find('option:selected');
         const isCashAccount = String($accOpt.attr('data-is-cash') || '0') === '1';
         const hasAccount = Boolean($accOpt.val());
         const $modeSelect = $('#am-payment-mode');
         const $refWrap = $('#am-payment-ref-wrap');
         const $refInput = $('#am-payment-ref');

         if (!hasAccount) {
            $modeSelect.find('option').prop('disabled', false).show();
            $refWrap.removeClass('d-none');
            return;
         }

         $modeSelect.find('option').each(function() {
            const val = String($(this).val());
            const isCashOpt = val === CASH_MODE_VAL;
            if (isCashAccount) {
               $(this).prop('disabled', !isCashOpt).toggle(isCashOpt);
            } else {
               $(this).prop('disabled', isCashOpt).toggle(!isCashOpt);
            }
         });

         if (isCashAccount) {
            $modeSelect.val(CASH_MODE_VAL);
            $refInput.val('');
            $refWrap.addClass('d-none');
         } else {
            if (String($modeSelect.val()) === CASH_MODE_VAL || !$modeSelect.val()) {
               const firstEnabled = $modeSelect.find('option:not(:disabled)').first();
               if (firstEnabled.length) {
                  $modeSelect.val(firstEnabled.val());
               }
            }
            $refWrap.removeClass('d-none');
         }
      }

      function syncBankBalanceHint() {
         const selected = $('#am-payment-bank-account-id').find('option:selected');
         const bal = selected.attr('data-balance');
         const accType = (selected.attr('data-type') || '').toUpperCase();
         if (!bal) {
            $('#am-payment-bank-balance-hint')
               .removeClass('text-success text-warning')
               .addClass('text-muted')
               .text('Select an account to debit balance & record bank transaction.');
         } else {
            const typeText = accType ? ' · ' + escapeHtml(accType) : '';
            $('#am-payment-bank-balance-hint')
               .removeClass('text-muted text-warning')
               .addClass('text-success')
               .html('Available Bank Balance: <strong>' + formatMoney(bal) + '</strong>' + typeText);
         }

         syncPaymentModeByAccount();
      }

      $('#am-payment-bank-account-id').on('change', syncBankBalanceHint);

      function resetLedgerToOverview() {
         $('#am-ledger-inner-tabs .nav-link').removeClass('active');
         $('#am-tab-overview-btn').addClass('active');
         $('#am-pane-bills, #am-pane-payments, #am-pane-add-payment').removeClass('show active');
         $('#am-pane-overview').addClass('show active');
      }

      function renderLedger(data) {
         const vendor = data.vendor || {};
         const summary = data.summary || {};
         const bills = Array.isArray(data.bills) ? data.bills : [];
         const billOptions = Array.isArray(data.bill_options) ? data.bill_options : [];
         const payments = Array.isArray(data.payments) ? data.payments : [];

         activeLedgerVendorId = vendor.id;
         activeLedgerVendorName = vendor.vendor_name || 'Vendor';
         currentBalanceDue = Number(summary.balance_due || 0);

         $('#am-khata-vendor-id').val(vendor.id || '');
         $('#am-khata-vendor-name').text(activeLedgerVendorName);
         $('.am-detail-vendor-name').text(activeLedgerVendorName);

         const meta = [];
         if (vendor.vendor_code) meta.push('Code: ' + vendor.vendor_code);
         if (vendor.phone) meta.push('Phone: ' + vendor.phone);
         $('#am-khata-vendor-meta').text(meta.join(' · '));

         $('#am-khata-total-billed').html(formatMoney(summary.total_billed));
         $('#am-khata-total-paid').html(formatMoney(summary.total_paid));
         $('#am-khata-balance-due').html(formatMoney(summary.balance_due));
         $('#am-fill-full-due-btn').toggleClass('d-none', currentBalanceDue <= 0);

         $('#am-bills-count-badge').text(bills.length);
         $('#am-payments-count-badge').text(payments.length);

         const billSelect = $('#am-payment-bill-id').empty();
         billOptions.forEach(function(opt) {
            billSelect.append(
               $('<option>').val(opt.id).text(opt.label)
            );
         });

         const billsTbody = $('#am-khata-bills-tbody').empty();
         if (bills.length === 0) {
            billsTbody.append('<tr><td colspan="3" class="text-center text-muted py-4">No bills recorded.</td></tr>');
         } else {
            bills.forEach(function(b) {
               const txType = Number(b.type);
               let badgeClass = 'bg-warning text-dark';
               if (txType === TYPE_PURCHASE) {
                  badgeClass = 'bg-success';
               } else if (txType === TYPE_PURCHASE_RETURN) {
                  badgeClass = 'bg-info text-dark';
               }

               const pendingTag = b.is_pending_repair ?
                  ' <span class="badge bg-light text-dark border">At Vendor</span>' :
                  '';
               const qtyPrefix = txType === TYPE_PURCHASE_RETURN ? '-' : '';
               const amountClass = txType === TYPE_PURCHASE_RETURN ? 'text-info' : 'text-dark';

               billsTbody.append(
                  '<tr>' +
                  '<td class="ps-3"><span class="badge ' + badgeClass + '">' + escapeHtml(b.type_label) + '</span>' +
                  '<div class="small text-muted">' + escapeHtml(b.date_label) + '</div></td>' +
                  '<td><div class="fw-semibold">' + escapeHtml(b.invoice_number) + pendingTag + '</div>' +
                  '<div class="small text-muted">' + escapeHtml(b.asset_name) + ' (' + qtyPrefix + Number(b.quantity || 0) + ' unit)</div></td>' +
                  '<td class="text-end pe-3 fw-semibold ' + amountClass + '">' + formatMoney(b.amount) + '</td>' +
                  '</tr>'
               );
            });
         }

         const paymentsTbody = $('#am-khata-payments-tbody').empty();
         if (payments.length === 0) {
            paymentsTbody.append('<tr><td colspan="3" class="text-center text-muted py-4">No payments recorded.</td></tr>');
         } else {
            payments.forEach(function(p) {
               const billBadge = p.bill_ref ?
                  ' <span class="badge bg-primary-subtle text-primary border">' + escapeHtml(p.bill_ref) + '</span>' :
                  '';
               const bankBadge = p.bank_info ?
                  '<div class="small text-primary mt-1"><i class="bi bi-bank me-1"></i>' + escapeHtml(p.bank_info) + '</div>' :
                  '';
               const balAfterText = (p.balance_after !== null && p.balance_after !== undefined) ?
                  '<div class="small text-muted">Bank Bal: ' + formatMoney(p.balance_after) + '</div>' :
                  '';

               paymentsTbody.append(
                  '<tr>' +
                  '<td class="ps-3"><div class="fw-semibold">' + escapeHtml(p.payment_date_label) + '</div>' +
                  '<span class="badge bg-light text-dark border">' + escapeHtml(p.payment_mode_label) + '</span>' + billBadge +
                  bankBadge + '</td>' +
                  '<td><div class="small fw-medium">Ref: ' + escapeHtml(p.reference_no) + '</div>' +
                  '<div class="small text-muted">' + escapeHtml(p.notes) + '</div></td>' +
                  '<td class="text-end pe-3"><div class="fw-semibold text-success">' + formatMoney(p.amount) + '</div>' +
                  balAfterText +
                  '<button type="button" class="btn btn-sm btn-link text-danger p-0 mt-1 am-revert-payment" ' +
                  'data-payment-id="' + Number(p.id) + '" ' +
                  'data-amount="' + escapeHtml(formatMoney(p.amount)) + '" ' +
                  'data-date="' + escapeHtml(p.payment_date_label) + '" ' +
                  'data-mode="' + escapeHtml(p.payment_mode_label) + '" ' +
                  'data-bank="' + escapeHtml(p.bank_info || 'None (Cash / Outside Bank)') + '" ' +
                  'title="Revert Payment">' +
                  '<i class="bi bi-arrow-counterclockwise me-1"></i>Revert</button></td>' +
                  '</tr>'
               );
            });
         }
      }

      function loadVendorLedger(vendorId, openMain = false) {
         const url = "{{ route('am.vendors.ledger', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(vendorId));
         $.get(url, function(res) {
            renderLedger(res);
            if (openMain) {
               ledgerModal.show();
            }
         }).fail(function(xhr) {
            if (typeof formValidation !== 'undefined') {
               formValidation.requestError(document.body, xhr, 'Could not load vendor ledger.');
            }
         });
      }

      $(document).on('click', '.am-revert-payment', function() {
         const btn = $(this);
         const paymentId = btn.data('payment-id');
         const vendorId = activeLedgerVendorId || $('#am-khata-vendor-id').val();
         if (!vendorId || !paymentId) return;

         $('#am-revert-payment-id').val(paymentId);
         $('#am-revert-payment-vendor-id').val(vendorId);
         $('#am-revert-payment-amount').html(btn.attr('data-amount') || '&#8377;0.00');
         $('#am-revert-payment-date').text(btn.attr('data-date') || '-');
         $('#am-revert-payment-mode').text(btn.attr('data-mode') || '-');
         $('#am-revert-payment-bank').text(btn.attr('data-bank') || 'None (Cash / Outside Bank)');

         revertPaymentModal.show();
      });

      $('#am-confirm-revert-payment-btn').on('click', function() {
         const paymentId = $('#am-revert-payment-id').val();
         const vendorId = $('#am-revert-payment-vendor-id').val() || activeLedgerVendorId;
         if (!vendorId || !paymentId) return;

         const revertBtn = $(this).prop('disabled', true).text('Reverting...');
         const url = "{{ route('am.vendors.payments.destroy', ['id' => '__id__', 'paymentId' => '__pid__']) }}"
            .replace('__id__', encodeURIComponent(vendorId))
            .replace('__pid__', encodeURIComponent(paymentId));

         $.ajax({
            url: url,
            type: 'POST',
            data: {
               _method: 'DELETE',
               _token: csrfToken
            },
            success: function(res) {
               revertPaymentModal.hide();
               if (typeof showAlert === 'function') {
                  showAlert('success', res.message || 'Payment reverted.');
               }
               loadVendorLedger(vendorId, false);
               vendorsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(document.getElementById('am-revert-payment-modal'), xhr, 'Error reverting payment.');
               }
            },
            complete: function() {
               revertBtn.prop('disabled', false).html('<i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Confirm Revert');
            }
         });
      });

      const vendorsTable = $('#am-vendors-table').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('am.vendors.datatable') }}",
            data: function(params) {
               params.vendor_type = $('#am-vendors-type-filter').val();
               params.status = $('#am-vendors-status-filter').val();
            }
         },
         dom: '<"d-none"f>rtip',
         initComplete: function() {
            mountAmTableControls(this.api(), {
               excelColumns: [0, 1, 2, 3],
               pdfUrl: "{{ route('am.vendors.export.pdf') }}"
            });
         },
         columns: [{
               data: 'vendor_info',
               name: 'vendor_name'
            },
            {
               data: 'type_badge',
               name: 'vendor_type'
            },
            {
               data: 'contact_col',
               name: 'phone',
               orderable: false
            },
            {
               data: 'balance_due_col',
               name: 'id',
               className: 'text-end',
               orderable: false,
               searchable: false
            },
            {
               data: 'status_badge',
               name: 'status',
               className: 'text-center'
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

      $('#am-vendors-filter').on('click', function(e) {
         e.stopPropagation();
      });

      $('#am-vendors-type-filter, #am-vendors-status-filter').on('change', function() {
         syncVendorsFilterIndicator();
         vendorsTable.ajax.reload();
      });

      $('#am-vendors-reset-filters').on('click', function(e) {
         e.stopPropagation();
         $('#am-vendors-type-filter, #am-vendors-status-filter').val('');
         syncVendorsFilterIndicator();
         vendorsTable.ajax.reload();
      });

      syncVendorsFilterIndicator();

      function setVendorForm(data) {
         const form = document.getElementById('am-vendor-form');
         form.reset();
         if (typeof formValidation !== 'undefined') {
            formValidation.clear(form);
         }

         const isEdit = Boolean(data && data.id);
         $('#am-vendor-method').val(isEdit ? 'PUT' : 'POST');
         $('#am-vendor-id').val(isEdit ? data.id : '');
         $('#am-vendor-modal-title').text(isEdit ? 'Edit Vendor' : 'Add Vendor');

         $('#am-vendor-name').val(data ? data.vendor_name : '');
         $('#am-vendor-code').val(data ? data.vendor_code : '');
         $('#am-vendor-type').val(data && data.vendor_type ? data.vendor_type : 'both');
         $('#am-vendor-contact-person').val(data ? data.contact_person : '');
         $('#am-vendor-phone').val(data ? data.phone : '');
         $('#am-vendor-email').val(data ? data.email : '');
         $('#am-vendor-address').val(data ? data.address : '');
         $('#am-vendor-notes').val(data ? data.notes : '');
         $('#am-vendor-status').val(data && data.status !== undefined ? data.status : '1');
      }

      $('#am-open-add-vendor-btn').on('click', function() {
         setVendorForm(null);
         vendorModal.show();
      });

      $(document).on('click', '.am-edit-vendor', function() {
         const btn = $(this);
         setVendorForm({
            id: btn.data('id'),
            vendor_name: btn.data('vendor_name'),
            vendor_code: btn.data('vendor_code'),
            vendor_type: btn.data('vendor_type'),
            contact_person: btn.data('contact_person'),
            phone: btn.data('phone'),
            email: btn.data('email'),
            address: btn.data('address'),
            notes: btn.data('notes'),
            status: btn.data('status')
         });
         vendorModal.show();
      });

      $('#am-vendor-form').on('submit', function(e) {
         e.preventDefault();
         if (typeof formValidation !== 'undefined' && !formValidation.validate(this)) {
            return;
         }

         const id = $('#am-vendor-id').val();
         const url = id ?
            "{{ route('am.vendors.update', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)) :
            "{{ route('am.vendors.store') }}";

         const submitBtn = $('#am-save-vendor-btn').prop('disabled', true).text('Saving...');

         $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
               vendorModal.hide();
               if (typeof showAlert === 'function') {
                  showAlert('success', res.message || 'Saved successfully.');
               }
               vendorsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(document.getElementById('am-vendor-form'), xhr, 'Error saving vendor.');
               }
            },
            complete: function() {
               submitBtn.prop('disabled', false).text('Save Vendor');
            }
         });
      });

      $(document).on('change', '.am-vendor-status-toggle', function() {
         const id = $(this).data('id');
         const status = $(this).is(':checked') ? 1 : 0;

         $.ajax({
            url: "{{ route('am.vendors.update-status') }}",
            type: 'POST',
            data: {
               id: id,
               status: status,
               _token: csrfToken
            },
            success: function(res) {
               if (typeof showAlert === 'function') {
                  showAlert('success', res.message || 'Status updated.');
               }
               vendorsTable.ajax.reload(null, false);
            }
         });
      });

      $(document).on('click', '.am-delete-vendor', function() {
         $('#am-delete-vendor-id').val($(this).data('id'));
         $('#am-delete-vendor-name').text($(this).data('name'));
         deleteModal.show();
      });

      $('#am-confirm-delete-vendor-btn').on('click', function() {
         const id = $('#am-delete-vendor-id').val();
         const deleteBtn = $(this).prop('disabled', true).text('Removing...');

         $.ajax({
            url: "{{ route('am.vendors.destroy', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(id)),
            type: 'POST',
            data: {
               _method: 'DELETE',
               _token: csrfToken
            },
            success: function(res) {
               deleteModal.hide();
               if (typeof showAlert === 'function') {
                  showAlert('success', res.message || 'Vendor removed.');
               }
               vendorsTable.ajax.reload(null, false);
            },
            complete: function() {
               deleteBtn.prop('disabled', false).html('<i class="bi bi-trash3 me-1" aria-hidden="true"></i>Confirm Remove');
            }
         });
      });

      $(document).on('click', '.am-open-vendor-ledger', function() {
         const paymentForm = document.getElementById('am-vendor-payment-form');
         if (paymentForm) {
            paymentForm.reset();
            $('#am-payment-date').val("{{ today()->toDateString() }}");
            syncBankBalanceHint();
            if (typeof formValidation !== 'undefined') {
               formValidation.clear(paymentForm);
            }
         }
         resetLedgerToOverview();
         loadVendorLedger($(this).data('id'), true);
      });

      $('#am-fill-full-due-btn').on('click', function() {
         if (currentBalanceDue > 0) {
            $('#am-payment-amount').val(currentBalanceDue.toFixed(2)).focus();
         }
      });

      $('#am-vendor-payment-form').on('submit', function(e) {
         e.preventDefault();
         if (typeof formValidation !== 'undefined' && !formValidation.validate(this)) {
            return;
         }

         const vendorId = activeLedgerVendorId || $('#am-khata-vendor-id').val();
         if (!vendorId) return;

         const url = "{{ route('am.vendors.payments.store', ['id' => '__id__']) }}".replace('__id__', encodeURIComponent(vendorId));
         const btn = $('#am-save-payment-btn').prop('disabled', true).text('Saving...');

         $.ajax({
            url: url,
            type: 'POST',
            data: $(this).serialize(),
            success: function(res) {
               if (typeof showAlert === 'function') {
                  showAlert('success', res.message || 'Payment recorded.');
               }
               document.getElementById('am-vendor-payment-form').reset();
               $('#am-payment-date').val("{{ today()->toDateString() }}");
               syncBankBalanceHint();
               resetLedgerToOverview();
               loadVendorLedger(vendorId, false);
               vendorsTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(document.getElementById('am-vendor-payment-form'), xhr, 'Error saving payment.');
               }
            },
            complete: function() {
               btn.prop('disabled', false).html('<i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Save Payment');
            }
         });
      });
   });
</script>
@endsection