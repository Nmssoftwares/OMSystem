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

<!-- 1. Add Asset Modal -->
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
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1">
                                 <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-add-pay-full-btn">
                                    Pay Full
                                 </button>
                              </div>
                              <div class="input-floating-wrap">
                                 <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="paid_amount" id="am-add-paid-amount" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-paid-amount">Paid Amount (&#8377;)</label>
                              </div>
                              <div class="small mt-1" id="am-add-payment-status-hint"></div>
                           </div>
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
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
                              <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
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

<!-- 2. Edit Asset Modal (Basic Info Only; Qty, Cost & Vendor Disabled) -->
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

<!-- 3. Add Stock Modal -->
<div class="modal fade" id="am-add-stock-modal" tabindex="-1" aria-labelledby="am-add-stock-modal-title" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="am-add-stock-form" novalidate>
            @csrf
            <input type="hidden" id="am-stock-asset-id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-plus-circle fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="am-add-stock-modal-title">Add Stock Units</h5>
                     <small class="text-muted" id="am-stock-asset-name">Asset</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" min="1" max="100000" step="1" class="form-control" name="add_qty" id="am-add-stock-qty" value="1" placeholder=" " required>
                        <label class="form-label-joint" for="am-add-stock-qty">Quantity to Add*</label>
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="unit_cost" id="am-add-stock-cost" placeholder=" ">
                        <label class="form-label-joint" for="am-add-stock-cost">Unit Cost (&#8377;)</label>
                     </div>
                     <div class="small fw-semibold text-primary mt-1" id="am-add-stock-total-preview">
                        Total Amount: &#8377;0.00
                     </div>
                  </div>
                  <div class="col-md-4">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="invoice_number" id="am-add-stock-invoice" maxlength="100" placeholder=" ">
                        <label for="am-add-stock-invoice" class="form-label-joint">Invoice / Bill No.</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <select class="form-select" name="vendor_id" id="am-add-stock-vendor-id">
                           <option value="" selected>None / Third Party / Manual Stock In</option>
                           @foreach($purchaseVendors ?? [] as $vendor)
                           <option value="{{ $vendor->id }}">
                              {{ $vendor->vendor_name }}{{ $vendor->vendor_code ? ' (' . $vendor->vendor_code . ')' : '' }}
                           </option>
                           @endforeach
                        </select>
                        <label class="form-label-joint" for="am-add-stock-vendor-id">Vendor (Optional)</label>
                     </div>
                  </div>
                  <div class="col-md-6">
                     <div class="input-floating-wrap">
                        <input type="text" class="form-control" name="notes" id="am-add-stock-notes" maxlength="255" placeholder=" ">
                        <label class="form-label-joint" for="am-add-stock-notes">Notes</label>
                     </div>
                  </div>

                  <!-- Optional Stock Payment Details -->
                  <div class="col-12">
                     <div class="p-3 rounded-3 border bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                           <span class="small fw-bold text-uppercase text-muted">
                              <i class="bi bi-cash-coin me-1 text-success" aria-hidden="true"></i>Payment Details (Optional)
                           </span>
                           <span class="small text-muted" id="am-stock-payment-bank-hint"></span>
                        </div>
                        <div class="row g-3">
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1">
                                 <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none" id="am-stock-pay-full-btn">
                                    Pay Full
                                 </button>
                              </div>
                              <div class="input-floating-wrap">
                                 <input type="number" min="0" max="999999999.99" step="0.01" class="form-control" name="paid_amount" id="am-add-stock-paid-amount" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-stock-paid-amount">Paid Amount (&#8377;)</label>
                              </div>
                              <div class="small mt-1" id="am-stock-payment-status-hint"></div>
                           </div>
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
                              <div class="input-floating-wrap">
                                 <select class="form-select" name="payment_mode" id="am-add-stock-payment-mode">
                                    @foreach($paymentModes ?? \App\Models\AmVendorPayment::MODES as $modeKey => $modeLabel)
                                    <option value="{{ $modeKey }}">{{ $modeLabel }}</option>
                                    @endforeach
                                 </select>
                                 <label class="form-label-joint" for="am-add-stock-payment-mode">Payment Mode</label>
                              </div>
                           </div>
                           <div class="col-md-4">
                              <div class="d-flex justify-content-end mb-1" style="min-height: 21px;"></div>
                              <div class="input-floating-wrap">
                                 <select class="form-select" name="bank_account_id" id="am-add-stock-bank-account-id">
                                    <option value="" data-balance="">Select Account</option>
                                 </select>
                                 <label class="form-label-joint" for="am-add-stock-bank-account-id">Company / Cash Account</label>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="input-floating-wrap">
                                 <input type="text" class="form-control" name="payment_reference_no" id="am-add-stock-payment-ref" maxlength="120" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-stock-payment-ref">Transaction / Reference No.</label>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <div class="input-floating-wrap">
                                 <input type="text" class="form-control" name="payment_notes" id="am-add-stock-payment-notes" maxlength="500" placeholder=" ">
                                 <label class="form-label-joint" for="am-add-stock-payment-notes">Payment Remarks</label>
                              </div>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn btn-success" id="am-confirm-add-stock-btn">Add Stock</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- 4. Delete Asset Modal -->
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