@extends('shared.layouts.app')

@section('styles')
<style>
   .um-slim-bar {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      padding: 10px 14px;
   }

   .um-nav-search {
      position: relative;
      width: 215px;
   }

   .um-nav-search i {
      position: absolute;
      left: 10px;
      top: 50%;
      transform: translateY(-50%);
      color: #94a3b8;
      font-size: 0.8rem;
      pointer-events: none;
   }

   .um-nav-search input {
      padding-left: 30px;
      padding-right: 10px;
      height: 32px;
      font-size: 0.8rem;
      border-radius: 9px;
      border: 1px solid #cbd5e1;
      background: #f8fafc;
      transition: all 0.15s ease;
   }

   .um-nav-search input:focus {
      background: #ffffff;
      border-color: #1d3557;
      box-shadow: 0 0 0 3px rgba(29, 53, 87, 0.1);
   }

   .um-export-group .btn {
      height: 32px;
      font-size: 0.76rem;
      font-weight: 600;
      padding: 0 10px;
      display: inline-flex;
      align-items: center;
      gap: 4px;
      border-color: #cbd5e1;
      background: #ffffff;
      color: #334155;
   }

   .um-export-group .btn:hover {
      background: #f1f5f9;
      color: #0f172a;
   }

   #usersTable_wrapper .dt-buttons,
   #usersTable_wrapper .dataTables_filter {
      display: none !important;
   }

   .um-field-label {
      font-size: 0.73rem;
      font-weight: 700;
      color: #475569;
      margin-bottom: 3px;
      display: block;
   }

   .um-mod-group {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 10px;
      overflow: hidden;
      height: 100%;
   }

   .um-mod-group-head {
      background: #f1f5f9;
      padding: 6px 10px;
      border-bottom: 1px solid #e2e8f0;
      font-size: 0.76rem;
      font-weight: 700;
      color: #1e293b;
   }

   .um-mod-list {
      padding: 8px;
      display: flex;
      flex-direction: column;
      gap: 5px;
   }

   .um-mod-item {
      background: #ffffff;
      border: 1px solid #e2e8f0;
      border-radius: 7px;
      padding: 5px 9px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      cursor: pointer;
      transition: all 0.14s ease;
      margin-bottom: 0;
   }

   .um-mod-item:hover {
      border-color: #94a3b8;
      background: #f8fafc;
   }

   .um-mod-item.checked {
      border-color: #1d3557;
      background: #eff6ff;
   }

   .um-mod-name {
      font-size: 0.78rem;
      font-weight: 600;
      color: #1e293b;
   }

   #userFab {
      position: fixed;
      right: max(1.5rem, env(safe-area-inset-right));
      bottom: calc(1.5rem + env(safe-area-inset-bottom));
      z-index: 1035;
      display: flex;
      flex-direction: column-reverse;
      align-items: center;
      gap: .8rem;
   }

   #userFab .fab-circle {
      display: grid;
      place-items: center;
      width: 46px;
      height: 46px;
      border-radius: 50%;
      border: 1px solid #ffffff45;
      background: var(--fab-color, #0f2a52);
      color: white;
      font-size: 1.15rem;
      box-shadow: 0 5px 14px rgba(15, 42, 82, .22);
      transition: transform .18s ease, filter .18s ease;
   }

   #userFab .fab-circle:hover {
      transform: translateY(-2px);
      filter: brightness(1.12);
   }

   #userFab .fab-circle:focus-visible {
      outline: 3px solid #83b9ff;
      outline-offset: 3px;
   }

   #userFab #userFabToggle {
      width: 56px;
      height: 56px;
      font-size: 1.65rem;
   }

   #userFabToggle i {
      display: grid;
      transition: transform .22s ease;
   }

   #userFabToggle[aria-expanded="true"] i {
      transform: rotate(45deg);
   }

   #userTools {
      display: flex;
      flex-direction: column;
      gap: .75rem;
      visibility: hidden;
      opacity: 0;
      transform: translateY(14px);
      transition: opacity .18s, transform .18s, visibility .18s;
   }

   #userFabToggle[aria-expanded="true"]+#userTools {
      visibility: visible;
      opacity: 1;
      transform: none;
   }

   #uploadUsersModal .btn-import {
      background: #0f2a52;
      color: white;
      border: 1px solid #ffffff40;
   }

   [data-theme="dark"] .um-slim-bar {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .um-nav-search input,
   [data-theme="dark"] .um-export-group .btn {
      background: rgba(255, 255, 255, 0.06);
      border-color: rgba(255, 255, 255, 0.16);
      color: #f1f5f9;
   }

   [data-theme="dark"] .um-field-label {
      color: #cbd5e1;
   }

   [data-theme="dark"] .um-mod-group {
      background: rgba(255, 255, 255, 0.03);
      border-color: rgba(255, 255, 255, 0.12);
   }

   [data-theme="dark"] .um-mod-group-head {
      background: rgba(255, 255, 255, 0.06);
      border-bottom-color: rgba(255, 255, 255, 0.12);
      color: #f8fafc;
   }

   [data-theme="dark"] .um-mod-item {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.12);
   }

   [data-theme="dark"] .um-mod-item.checked {
      background: rgba(59, 130, 246, 0.18);
      border-color: #3b82f6;
   }

   [data-theme="dark"] .um-mod-name {
      color: #f1f5f9;
   }

   [data-theme="dark"] #userFab .fab-circle {
      border-color: #ffffff60;
      box-shadow: 0 4px 16px #0005;
   }

   @media (prefers-reduced-motion: reduce) {

      #userFab *,
      #userFab .fab-circle {
         transition: none;
      }
   }
</style>
@endsection

@section('content')
@php
$isAdminList = (int) ($role ?? 3) === 2;
$pageLabel = $isAdminList ? 'Admins' : 'Users';
$addLabel = $isAdminList ? 'Add Admin' : 'Add User';
$pageIcon = $isAdminList ? 'bi-person-badge' : 'bi-people';
@endphp

<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <header class="view-page-header shadow-sm mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
               <div class="d-flex align-items-center gap-2">
                  <h1 class="view-page-title mb-0">
                     <i class="bi {{ $pageIcon }} text-primary me-1" aria-hidden="true"></i>{{ $pageLabel }}
                  </h1>
               </div>

               <div class="d-flex flex-wrap align-items-center gap-2">
                  <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                     <div class="view-page-search">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="text" class="form-control" id="customTableSearch" placeholder="Search {{ strtolower($pageLabel) }}..." aria-label="Search {{ strtolower($pageLabel) }}">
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
                  <a href="{{ route('um.users.create', ['role' => $role ?? 3]) }}" class="btn view-page-action" title="{{ $addLabel }}" aria-label="{{ $addLabel }}"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>{{ $addLabel }}</a>
               </div>
            </div>
         </header>

         <div class="card-soft datatable-card shadow-sm position-relative">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100 mb-0" id="usersTable">
                  <thead>
                     <tr>
                        <th>User Details</th>
                        <th>Company</th>
                        <th>Contact Info</th>
                        <th>Daily Wage</th>
                        <th class="text-center">Settled Amount</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Actions</th>
                     </tr>
                  </thead>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>

<!-- 1. Change Password Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="changePasswordForm" novalidate>
            @csrf
            <input type="hidden" name="user_id" id="modal_user_id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-success-subtle text-success p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-key-fill fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="changePasswordModalTitle">Reset Password</h5>
                     <small class="text-muted">Set a new login password for this account.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="d-flex align-items-center gap-2">
                  <div class="w-100">
                     <div class="input-floating-wrap">
                        <input type="password" class="form-control" name="password" id="modal_password" minlength="6" placeholder=" " required>
                        <label for="modal_password" class="form-label-joint">New Password* (min 6 chars)</label>
                     </div>
                  </div>
                  <button type="button"
                     class="btn btn-outline-secondary d-flex align-items-center justify-content-center"
                     id="toggleModalPwdBtn"
                     title="Show/Hide"
                     aria-label="Show or hide password"
                     style="height: 38px; width: 42px; border-radius: 8px; flex-shrink: 0;">
                     <i class="bi bi-eye fs-6" aria-hidden="true"></i>
                  </button>
               </div>
               <small class="text-danger error mt-1 d-block" id="modal_password_error"></small>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn" id="savePasswordBtn" style="background-color: #334e68; color: #fff; border: none;">Update Password</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- 2. Update Daily Wage Modal -->
<div class="modal fade" id="updateWageModal" tabindex="-1" aria-labelledby="updateWageModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="updateWageForm" novalidate>
            @csrf
            <input type="hidden" name="user_id" id="wage_user_id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-warning-subtle text-warning p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-currency-rupee fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="updateWageModalTitle">Update Daily Wage</h5>
                     <small class="text-muted">Update the daily wage rate for this account.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="input-floating-wrap">
                  <input type="number" step="1" min="0" class="form-control" name="current_wage" id="modal_current_wage" placeholder=" " required>
                  <label for="modal_current_wage" class="form-label-joint">Daily Wage (₹)*</label>
               </div>
               <small class="text-danger error mt-1 d-block" id="modal_wage_error"></small>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn" id="saveWageBtn" style="background-color: #334e68; color: #fff; border: none;">Update Wage</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- 3. Wage History Logs Modal -->
<div class="modal fade" id="wageHistoryModal" tabindex="-1" aria-labelledby="wageHistoryModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-info-subtle text-info p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-clock-history fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="wageHistoryModalTitle">Daily Wage Audit Logs</h5>
                  <small class="text-muted">Track previous and updated daily wage changes.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4" style="max-height: 70vh; overflow-y: auto;">
            <div class="table-responsive border rounded-3">
               <table class="table table-hover table-sm align-middle mb-0">
                  <thead class="table-light">
                     <tr>
                        <th class="py-2 ps-3">Old Wage</th>
                        <th class="py-2">New Wage</th>
                        <th class="py-2">Changed By</th>
                        <th class="py-2 pe-3">Date &amp; Time</th>
                     </tr>
                  </thead>
                  <tbody id="wageHistoryTableBody"></tbody>
               </table>
            </div>
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
         </div>
      </div>
   </div>
</div>

<!-- 4. Manage Modules Modal -->
<div class="modal fade" id="manageModulesModal" tabindex="-1" aria-labelledby="manageModulesModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content border-0 shadow">
         <form id="manageModulesForm" novalidate>
            @csrf
            <input type="hidden" name="user_id" id="module_user_id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-grid-3x3-gap-fill fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="manageModulesModalTitle">Manage Assigned Modules</h5>
                     <small class="text-muted">Configure active groups and modules for this account.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4" style="max-height: 70vh; overflow-y: auto;">
               <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                  <span class="text-muted small">Select or toggle modules:</span>
                  <div class="d-flex flex-wrap gap-2">
                     <button type="button" class="btn btn-outline-primary btn-sm" id="userModalSelectAll">Select All</button>
                     <button type="button" class="btn btn-outline-secondary btn-sm" id="userModalDeselectAll">Deselect All</button>
                  </div>
               </div>
               <div id="modulesContainer"></div>
               <small class="text-danger error d-block mt-2" id="modal_modules_error"></small>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn" id="saveModulesBtn" style="background-color: #334e68; color: #fff; border: none;">Save Modules</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- 5. Settle User Modal -->
<div class="modal fade" id="settleUserModal" tabindex="-1" aria-labelledby="settleUserModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-dark-subtle text-dark p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-check2-circle fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="settleUserModalTitle">Settle Account</h5>
                  <small class="text-muted" id="settleRangeInfo">Range: -</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <input type="hidden" id="settle_user_id">

            <div class="row g-3 mb-3">
               <div class="col-md-4">
                  <label for="lastAttendanceDate" class="um-field-label">Last Attendance Date</label>
                  <input type="date" class="form-control form-control-sm" id="lastAttendanceDate" name="last_attendance_date">
               </div>
               <div class="col-md-4">
                  <label for="lastPettyCashDate" class="um-field-label">Last Petty Cash Date</label>
                  <input type="date" class="form-control form-control-sm" id="lastPettyCashDate" name="last_petty_cash_date">
               </div>
               <div class="col-md-4">
                  <label for="settleCurrentWageInput" class="um-field-label">Current Wage (₹ / Day)</label>
                  <div class="input-group input-group-sm">
                     <span class="input-group-text">₹</span>
                     <input type="number" step="0.01" min="0" class="form-control fw-bold text-success" id="settleCurrentWageInput" name="current_wage">
                     <button type="button" class="btn btn-outline-success" id="saveSettleWageBtn" title="Save Wage &amp; Recalculate">Save</button>
                  </div>
                  <small class="text-danger d-block mt-1" id="settleWageError"></small>
               </div>
            </div>

            <div class="row g-2 mb-3">
               <div class="col-sm-6">
                  <div class="border rounded-3 p-2 bg-light">
                     <div class="small text-muted">Attendance Subtotal</div>
                     <div class="fw-bold text-success" id="settleAttTotal">₹ 0.00</div>
                  </div>
               </div>
               <div class="col-sm-6">
                  <div class="border rounded-3 p-2 bg-light">
                     <div class="small text-muted">Last Settled Amount</div>
                     <div class="fw-bold text-primary" id="settleLastAmount">₹ 0.00</div>
                  </div>
               </div>
            </div>

            <h6 class="fw-bold small text-dark mb-2">Pending Attendance (Month-wise)</h6>
            <div class="table-responsive border rounded-3 mb-3">
               <table class="table table-sm table-hover align-middle mb-0">
                  <thead class="table-light">
                     <tr>
                        <th class="ps-3">Month</th>
                        <th class="text-end">Days</th>
                        <th class="text-end">Wage</th>
                        <th class="text-end pe-3">Amount</th>
                     </tr>
                  </thead>
                  <tbody id="settleAttendanceBody">
                     <tr>
                        <td colspan="4" class="text-center text-muted py-3">Loading...</td>
                     </tr>
                  </tbody>
               </table>
            </div>

            <div class="row g-3 align-items-end">
               <div class="col-md-6">
                  <label for="finalSettleAmountInput" class="um-field-label">Final Settle Amount (₹)*</label>
                  <div class="input-group input-group-sm">
                     <span class="input-group-text">₹</span>
                     <input type="number" step="0.01" min="0" class="form-control fw-bold" id="finalSettleAmountInput" name="settlement_amount">
                  </div>
               </div>
               <div class="col-md-6">
                  <label for="settlementAdjustmentType" class="um-field-label">Settlement Type (Credit / Debit)*</label>
                  <select class="form-select form-select-sm fw-semibold" id="settlementAdjustmentType" name="adjustment_type">
                     <option value="1">Credit (+)</option>
                     <option value="2">Debit (-)</option>
                  </select>
               </div>
            </div>
            <small class="text-danger d-block mt-1" id="settleFormError"></small>
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-dark" id="openConfirmSettlementBtn">
               <i class="bi bi-check2-circle me-1"></i>Save Settlement
            </button>
         </div>
      </div>
   </div>
</div>

<!-- 6. Confirm Settlement Modal -->
<div class="modal fade" id="confirmSettlementModal" tabindex="-1" aria-labelledby="confirmSettlementModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <h5 class="modal-title fw-bold mb-0" id="confirmSettlementModalTitle">Confirm Settlement</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <p class="small text-muted mb-3">
               Please review the summary below. Confirming will record this settlement and close pending attendance and petty cash entries up to the selected dates.
            </p>
            <ul class="list-group list-group-flush small border rounded-3">
               <li class="list-group-item d-flex justify-content-between">
                  <span>User</span>
                  <strong id="confirmSettleUserName">-</strong>
               </li>
               <li class="list-group-item d-flex justify-content-between">
                  <span>Attendance Up To</span>
                  <strong id="confirmAttDate">-</strong>
               </li>
               <li class="list-group-item d-flex justify-content-between">
                  <span>Petty Cash Up To</span>
                  <strong id="confirmPcDate">-</strong>
               </li>
               <li class="list-group-item d-flex justify-content-between">
                  <span>Attendance Subtotal</span>
                  <strong id="confirmAttSubtotal">₹ 0.00</strong>
               </li>
               <li class="list-group-item d-flex justify-content-between">
                  <span>Final Settle Amount</span>
                  <strong class="text-primary" id="confirmFinalAmount">₹ 0.00</strong>
               </li>
               <li class="list-group-item d-flex justify-content-between">
                  <span>Settlement Type</span>
                  <strong id="confirmAdjustmentType">Credit (+)</strong>
               </li>
            </ul>
         </div>
         <div class="modal-footer bg-light">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Back</button>
            <button type="button" class="btn btn-success" id="confirmSettlementBtn">Confirm &amp; Settle</button>
         </div>
      </div>
   </div>
</div>

@if(!$isAdminList)
<div id="userFab">
   <button type="button" id="userFabToggle" class="fab-circle" aria-label="User import actions"
      aria-controls="userTools" aria-expanded="false">
      <i class="bi bi-plus-lg" aria-hidden="true"></i>
   </button>
   <div id="userTools" role="group" aria-label="User import actions" inert>
      <a href="{{ route('um.users.download-template') }}" class="fab-circle" style="--fab-color:#2563eb"
         title="Download Excel Format" aria-label="Download Excel Format" data-bs-placement="left">
         <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i>
      </a>
      <button type="button" class="fab-circle" style="--fab-color:#15803d" id="uploadUsersBtn"
         title="Upload Excel" aria-label="Upload Excel" data-bs-placement="left">
         <i class="bi bi-cloud-arrow-up" aria-hidden="true"></i>
      </button>
   </div>
</div>

<div class="modal fade" id="uploadUsersModal" tabindex="-1" aria-labelledby="userUploadTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <form id="userImportForm" class="modal-content" action="{{ route('um.users.import') }}" method="post" enctype="multipart/form-data">
         @csrf
         <div class="modal-header">
            <h5 class="modal-title fw-bold" id="userUploadTitle">Import Users</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body">
            <div id="userImportError" class="alert alert-danger small" role="alert" hidden></div>
            <p class="small">Use columns in this order: <strong>First Name*, Last Name, Email ID*, Contact Number*, Gender, Daily Wage*, Password*</strong>.
               All imported rows will be created with fixed role <strong>User</strong>. Duplicate emails/phones are skipped.</p>
            <label for="userImportFile" class="form-label">Excel or CSV file</label>
            <input id="userImportFile" name="file" type="file" class="form-control" accept=".csv,.txt,.xls" required>
            <div class="form-text">.xls (first worksheet) or UTF-8 CSV · Up to 5 MB</div>
            <a class="d-inline-block small mt-3" href="{{ route('um.users.download-template') }}">
               <i class="bi bi-download me-1" aria-hidden="true"></i>Download Excel Format
            </a>
         </div>
         <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-import">Import Users</button>
         </div>
      </form>
   </div>
</div>
@endif
@endsection

@section('scripts')
<script>
   let dataTable;
   let currentAttendanceSubtotal = 0;
   let currentSettlementUserName = 'User';
   let adjustmentManuallyChanged = false;

   function escapeHtml(val) {
      return String(val ?? '')
         .replace(/&/g, '&amp;')
         .replace(/</g, '&lt;')
         .replace(/>/g, '&gt;')
         .replace(/"/g, '&quot;')
         .replace(/'/g, '&#039;');
   }

   function dateOffsetIso(daysOffset) {
      const now = new Date();
      now.setDate(now.getDate() + daysOffset);
      const offsetMs = now.getTimezoneOffset() * 60000;
      return new Date(now.getTime() - offsetMs).toISOString().slice(0, 10);
   }

   function formatRupee(val) {
      const num = Number(val || 0);
      return '₹ ' + num.toLocaleString('en-IN', {
         minimumFractionDigits: 2,
         maximumFractionDigits: 2
      });
   }

   $(document).ready(function() {
      dataTable = $('#usersTable').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('um.users.datatable') }}",
            data: {
               role: "{{ $role ?? 3 }}"
            }
         },
         dom: 'Bfrtip',
         buttons: [{
            extend: 'excel',
            text: 'Excel',
            className: 'buttons-excel dt-button',
            exportOptions: {
               columns: [0, 1, 2, 3, 4, 5],
               format: {
                  body: function(data, row, column) {
                     if (column === 5) {
                        return /checked/i.test(data || '') ? 'Active' : 'Inactive';
                     }
                     return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }],
         columns: [{
               data: 'user_details',
               name: 'users.first_name'
            },
            {
               data: 'company_name',
               name: 'company_id',
               orderable: false,
               searchable: false
            },
            {
               data: 'contact_info',
               name: 'users.phone'
            },
            {
               data: 'daily_wage',
               name: 'users.current_wage'
            },
            {
               data: 'settled_amount',
               name: 'latest_settlement.settlement_amount',
               className: 'text-center'
            },
            {
               data: 'status_badge',
               name: 'users.status',
               className: 'text-center'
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

      let searchTimer;
      $('#customTableSearch').on('keyup input', function() {
         const val = $(this).val();
         clearTimeout(searchTimer);
         searchTimer = setTimeout(() => {
            dataTable.search(val).draw();
         }, 250);
      });

      $('#customExcelBtn').on('click', function() {
         dataTable.button('.buttons-excel').trigger();
      });

      $('#customPdfBtn').on('click', function() {
         let role = "{{ $role ?? 3 }}";
         window.location.href = "{{ route('um.users.export.pdf') }}?role=" + role;
      });

      $('#toggleModalPwdBtn').on('click', function() {
         const $pwd = $('#modal_password');
         const isPwd = $pwd.attr('type') === 'password';
         $pwd.attr('type', isPwd ? 'text' : 'password');
         $(this).find('i').toggleClass('bi-eye bi-eye-slash');
      });

      $(document).on('change', '.status-toggle', function() {
         const toggle = $(this);
         const id = toggle.data('id');
         const status = toggle.is(':checked') ? 1 : 0;
         $('#nms-loader-overlay').addClass('active');

         $.ajax({
            url: "{{ route('um.users.update-status') }}",
            type: 'POST',
            data: {
               id: id,
               status: status,
               _token: '{{ csrf_token() }}'
            },
            success: function(response) {
               if (typeof showAlert === 'function') showAlert('success', response.message);
               dataTable.ajax.reload(null, false);
               $('#nms-loader-overlay').removeClass('active');
            },
            error: function(xhr) {
               toggle.prop('checked', !status);
               $('#nms-loader-overlay').removeClass('active');
               formValidation.requestError(document.getElementById('usersTable').closest('.card-soft'), xhr, 'Error updating status.');
            }
         });
      });

      $(document).on('click', '.changePasswordBtn', function() {
         $('#modal_user_id').val($(this).data('userid'));
         $('#modal_password').val('').attr('type', 'password');
         $('#toggleModalPwdBtn i').removeClass('bi-eye-slash').addClass('bi-eye');
         $('#modal_password_error').html('');
      });

      $('#changePasswordForm').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (!formValidation.validate(form)) return;
         let btn = $('#savePasswordBtn');
         btn.prop('disabled', true).text('Updating...');

         $.ajax({
            url: "{{ route('um.users.password.update') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               btn.prop('disabled', false).text('Update Password');
               $('#changePasswordModal').modal('hide');
               if (typeof showAlert === 'function') showAlert('success', response.message);
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Update Password');
               formValidation.requestError(form, xhr, 'Failed to update password.');
            }
         });
      });

      $(document).on('click', '.updateWageBtn', function() {
         $('#wage_user_id').val($(this).data('userid'));
         $('#modal_current_wage').val(parseInt($(this).data('wage')) || 0);
         $('#modal_wage_error').html('');
      });

      $('#updateWageForm').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (!formValidation.validate(form)) return;
         let btn = $('#saveWageBtn');
         btn.prop('disabled', true).text('Updating...');
         $('#modal_wage_error').html('');

         $.ajax({
            url: "{{ route('um.users.wage.update') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               btn.prop('disabled', false).text('Update Wage');
               $('#updateWageModal').modal('hide');
               if (typeof showAlert === 'function') showAlert('success', response.message);
               dataTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Update Wage');
               formValidation.requestError(form, xhr, 'Failed to update wage.');
            }
         });
      });

      $(document).on('click', '.viewWageHistoryBtn', function() {
         let userId = $(this).data('userid');
         $('#wageHistoryTableBody').html('<tr><td colspan="4" class="text-center py-3"><div class="spinner-border spinner-border-sm text-info"></div> Loading history...</td></tr>');

         $.ajax({
            url: "{{ route('um.users.wage.logs.get') }}",
            type: 'GET',
            data: {
               user_id: userId
            },
            success: function(response) {
               if (response.status === 'success') {
                  let logs = response.logs || [];
                  let rows = '';
                  if (logs.length > 0) {
                     $.each(logs, function(i, log) {
                        let adminName = log.admin ? (log.admin.first_name + ' ' + (log.admin.last_name || '')) : 'System / Admin';
                        let d = new Date(log.created_at);
                        let months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                        let formattedDate = `${String(d.getDate()).padStart(2, '0')}-${months[d.getMonth()]}-${d.getFullYear()} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`;

                        rows += `<tr>
                           <td class="ps-3"><span class="text-danger fw-semibold">₹ ${parseFloat(log.old_wage).toFixed(0)}</span></td>
                           <td><span class="text-success fw-semibold">₹ ${parseFloat(log.new_wage).toFixed(0)}</span></td>
                           <td>${escapeHtml(adminName)}</td>
                           <td class="pe-3"><small class="text-muted">${formattedDate}</small></td>
                        </tr>`;
                     });
                  } else {
                     rows = '<tr><td colspan="4" class="text-center text-muted py-3">No wage history logs found.</td></tr>';
                  }
                  $('#wageHistoryTableBody').html(rows);
               }
            },
            error: function() {
               $('#wageHistoryTableBody').html('<tr><td colspan="4" class="text-center text-danger py-3">Failed to load wage history.</td></tr>');
            }
         });
      });

      $(document).on('click', '.manageModulesBtn', function() {
         let userId = $(this).data('userid');
         $('#module_user_id').val(userId);
         $('#modulesContainer').html('<div class="text-center py-4 text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Loading modules...</div>');
         $('#modal_modules_error').html('');

         $.ajax({
            url: "{{ route('um.users.modules.get') }}",
            type: 'GET',
            data: {
               user_id: userId
            },
            success: function(response) {
               if (response.status === 'success') {
                  let html = '<div class="row g-3">';
                  let grouped = response.groupedModules || {};
                  let userModules = response.userModules || [];

                  $.each(grouped, function(groupName, modulesList) {
                     const groupSlug = groupName.toLowerCase().replace(/[^a-z0-9]/g, '-');
                     let groupModulesHtml = '';
                     let totalGroupItems = modulesList.length;
                     let checkedGroupItems = 0;

                     $.each(modulesList, function(index, mod) {
                        let isChecked = userModules.includes(mod.id);
                        if (isChecked) checkedGroupItems++;

                        groupModulesHtml += `
                           <div class="p-2 border rounded d-flex align-items-center justify-content-between bg-white mb-1 um-mod-item ${isChecked ? 'checked' : ''}">
                              <label class="form-check-label small fw-medium text-dark mb-0 text-truncate me-2" for="modCheck${mod.id}" style="cursor: pointer;">
                                 <i class="${escapeHtml(mod.icon || 'bi bi-app')} text-primary me-1"></i> ${escapeHtml(mod.name)}
                              </label>
                              <div class="form-check mb-0">
                                 <input class="form-check-input module-checkbox user-group-item-${groupSlug}" type="checkbox" id="modCheck${mod.id}" value="${mod.id}" name="modules[]" data-group="${groupSlug}" ${isChecked ? 'checked' : ''}>
                              </div>
                           </div>
                        `;
                     });

                     const isAllGroupChecked = (totalGroupItems === checkedGroupItems && totalGroupItems > 0);

                     html += `
                        <div class="col-md-6">
                           <div class="card border shadow-none h-100" style="border-radius: 8px; background: #fafbfe;">
                              <div class="card-header bg-light px-3 d-flex align-items-center justify-content-between border-bottom">
                                 <span class="fw-bold small text-dark mb-0">${escapeHtml(groupName)}</span>
                                 <div class="form-check mb-0">
                                    <input class="form-check-input user-group-master-switch" type="checkbox" id="user_grp_${groupSlug}" data-group="${groupSlug}" ${isAllGroupChecked ? 'checked' : ''} title="Toggle Entire Group">
                                 </div>
                              </div>
                              <div class="card-body p-2">${groupModulesHtml}</div>
                           </div>
                        </div>
                     `;
                  });

                  html += '</div>';
                  $('#modulesContainer').html(html);
               }
            },
            error: function() {
               $('#modulesContainer').html('<div class="text-danger text-center py-3">Failed to load modules.</div>');
            }
         });
      });

      $(document).on('change', '.user-group-master-switch', function() {
         const groupSlug = $(this).data('group');
         const isChecked = $(this).is(':checked');
         const $items = $('.user-group-item-' + groupSlug);
         $items.prop('checked', isChecked);
         $items.closest('.um-mod-item').toggleClass('checked', isChecked);
      });

      $(document).on('change', '#modulesContainer .module-checkbox', function() {
         const groupSlug = $(this).data('group');
         const total = $('.user-group-item-' + groupSlug).length;
         const checked = $('.user-group-item-' + groupSlug + ':checked').length;
         $('#user_grp_' + groupSlug).prop('checked', total === checked);
         $(this).closest('.um-mod-item').toggleClass('checked', $(this).is(':checked'));
      });

      $('#userModalSelectAll').on('click', function() {
         $('#modulesContainer .module-checkbox, .user-group-master-switch').prop('checked', true);
         $('#modulesContainer .um-mod-item').addClass('checked');
      });

      $('#userModalDeselectAll').on('click', function() {
         $('#modulesContainer .module-checkbox, .user-group-master-switch').prop('checked', false);
         $('#modulesContainer .um-mod-item').removeClass('checked');
      });

      $('#manageModulesForm').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (!formValidation.validate(form)) return;
         let btn = $('#saveModulesBtn');
         btn.prop('disabled', true).text('Saving...');
         $('#modal_modules_error').html('');

         if ($('.module-checkbox:checked').length === 0) {
            $('#modal_modules_error').text('Modules must include at least one selection.');
            btn.prop('disabled', false).text('Save Modules');
            return;
         }

         $.ajax({
            url: "{{ route('um.users.modules.update') }}",
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
               btn.prop('disabled', false).text('Save Modules');
               $('#manageModulesModal').modal('hide');
               if (typeof showAlert === 'function') showAlert('success', response.message);
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Save Modules');
               formValidation.requestError(form, xhr, 'Failed to update modules.');
            }
         });
      });

      function clampSettlementDate(inputSelector) {
         const minDate = dateOffsetIso(-30);
         const maxDate = dateOffsetIso(0);
         const $el = $(inputSelector);
         $el.attr('min', minDate).attr('max', maxDate);

         let val = $el.val() || maxDate;
         if (val < minDate) val = minDate;
         if (val > maxDate) val = maxDate;
         $el.val(val);
         return val;
      }

      function syncSuggestedAdjustmentType() {
         if (adjustmentManuallyChanged) return;
         const finalVal = Number($('#finalSettleAmountInput').val() || 0);
         const suggested = finalVal > currentAttendanceSubtotal ? '2' : '1';
         $('#settlementAdjustmentType').val(suggested);
      }

      function loadSettlementPreview(userId, attDate, pcDate) {
         const minDate = dateOffsetIso(-30);
         const maxDate = dateOffsetIso(0);
         $('#settleAttendanceBody').html('<tr><td colspan="4" class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div> Loading...</td></tr>');

         $.ajax({
            url: "{{ route('um.users.settlement.preview') }}",
            type: 'GET',
            data: {
               user_id: userId,
               last_attendance_date: attDate || maxDate,
               last_petty_cash_date: pcDate || maxDate
            },
            success: function(res) {
               if (res.status !== 'success') return;

               const wage = Number(res.user?.current_wage ?? 0);
               $('#settleCurrentWageInput').val(wage);

               const d = res.dates || {};
               const tag = d.used_30_day_fallback ? ' (30-day fallback)' : ' (from last settlement)';
               $('#settleRangeInfo').text(`Range: ${d.range_start_date || minDate} to ${d.last_attendance_date || maxDate}${tag}`);

               const s = res.summary || {};
               const last = res.last_settlement || {};
               const lastTypeLabel = Number(last.adjustment_type) === 2 ? 'Debit (-)' : 'Credit (+)';

               currentAttendanceSubtotal = Number(s.total_attendance_amount ?? 0);

               $('#settleAttTotal').text(formatRupee(currentAttendanceSubtotal));
               $('#settleLastAmount').text(last.exists ? `${formatRupee(last.amount)} (${lastTypeLabel})` : '₹ 0.00 (No prior)');
               $('#finalSettleAmountInput').val(currentAttendanceSubtotal.toFixed(2));
               adjustmentManuallyChanged = false;
               syncSuggestedAdjustmentType();

               const rows = Array.isArray(res.month_wise_attendance) ? res.month_wise_attendance : [];
               if (rows.length === 0) {
                  $('#settleAttendanceBody').html('<tr><td colspan="4" class="text-center text-muted py-3">No unsettled attendance found in this range.</td></tr>');
                  return;
               }

               let html = '';
               rows.forEach(row => {
                  html += `<tr>
                     <td class="ps-3 fw-semibold">${escapeHtml(row.month_label)}</td>
                     <td class="text-end">${Number(row.day_units || 0)}</td>
                     <td class="text-end">₹ ${Number(row.current_wage || 0).toFixed(2)}</td>
                     <td class="text-end pe-3 fw-semibold text-success">₹ ${Number(row.amount || 0).toFixed(2)}</td>
                  </tr>`;
               });

               html += `<tr class="table-light fw-bold">
                  <td class="ps-3">Attendance Subtotal</td>
                  <td class="text-end">${Number(s.total_day_units || 0)}</td>
                  <td class="text-end">-</td>
                  <td class="text-end pe-3">₹ ${currentAttendanceSubtotal.toFixed(2)}</td>
               </tr>`;

               $('#settleAttendanceBody').html(html);
            },
            error: function() {
               $('#settleAttendanceBody').html('<tr><td colspan="4" class="text-center text-danger py-3">Failed to load settlement preview.</td></tr>');
            }
         });
      }

      $(document).on('click', '.settleUserBtn', function() {
         const minDate = dateOffsetIso(-30);
         const maxDate = dateOffsetIso(0);
         const userId = $(this).data('userid');
         currentSettlementUserName = $(this).data('name') || 'User';
         const wage = Number($(this).data('wage') ?? 0);

         $('#settle_user_id').val(userId);
         $('#settleWageError').text('');
         $('#settleFormError').text('');
         $('#settleUserModalTitle').text('Settle Account — ' + currentSettlementUserName);
         $('#settleCurrentWageInput').val(wage);
         $('#finalSettleAmountInput').val('0.00');
         $('#settlementAdjustmentType').val('1');
         adjustmentManuallyChanged = false;

         $('#lastAttendanceDate').attr({
            min: minDate,
            max: maxDate
         }).val(maxDate);
         $('#lastPettyCashDate').attr({
            min: minDate,
            max: maxDate
         }).val(maxDate);

         loadSettlementPreview(userId, maxDate, maxDate);
      });

      $('#lastAttendanceDate, #lastPettyCashDate').on('change', function() {
         const attDate = clampSettlementDate('#lastAttendanceDate');
         const pcDate = clampSettlementDate('#lastPettyCashDate');
         const userId = $('#settle_user_id').val();
         if (!userId) return;
         loadSettlementPreview(userId, attDate, pcDate);
      });

      $('#finalSettleAmountInput').on('input change', function() {
         syncSuggestedAdjustmentType();
      });

      $('#settlementAdjustmentType').on('change', function() {
         adjustmentManuallyChanged = true;
      });

      $('#saveSettleWageBtn').on('click', function() {
         const userId = $('#settle_user_id').val();
         const wageVal = $('#settleCurrentWageInput').val();
         $('#settleWageError').text('');

         if (!userId) return;
         if (wageVal === '' || Number(wageVal) < 0 || Number.isNaN(Number(wageVal))) {
            $('#settleWageError').text('Please enter a valid wage (0 or greater).');
            return;
         }

         const $btn = $(this);
         $btn.prop('disabled', true).text('...');

         $.ajax({
            url: "{{ route('um.users.settlement.wage.update') }}",
            type: 'POST',
            data: {
               user_id: userId,
               current_wage: wageVal,
               _token: '{{ csrf_token() }}'
            },
            success: function(res) {
               $btn.prop('disabled', false).text('Save');
               if (typeof showAlert === 'function') showAlert('success', res.message);
               dataTable.ajax.reload(null, false);
               loadSettlementPreview(
                  userId,
                  clampSettlementDate('#lastAttendanceDate'),
                  clampSettlementDate('#lastPettyCashDate')
               );
            },
            error: function(xhr) {
               $btn.prop('disabled', false).text('Save');
               const msg = xhr.responseJSON?.errors?.current_wage?.[0] || xhr.responseJSON?.message || 'Failed to update wage.';
               $('#settleWageError').text(msg);
            }
         });
      });

      $('#openConfirmSettlementBtn').on('click', function() {
         $('#settleFormError').text('');
         const finalAmount = Number($('#finalSettleAmountInput').val());
         const adjType = $('#settlementAdjustmentType').val();
         const attDate = clampSettlementDate('#lastAttendanceDate');
         const pcDate = clampSettlementDate('#lastPettyCashDate');

         if (Number.isNaN(finalAmount) || finalAmount < 0) {
            $('#settleFormError').text('Please enter a valid Final Settle Amount (0 or greater).');
            return;
         }

         $('#confirmSettleUserName').text(currentSettlementUserName);
         $('#confirmAttDate').text(attDate);
         $('#confirmPcDate').text(pcDate);
         $('#confirmAttSubtotal').text(formatRupee(currentAttendanceSubtotal));
         $('#confirmFinalAmount').text(formatRupee(finalAmount));
         $('#confirmAdjustmentType').text(adjType === '2' ? 'Debit (-)' : 'Credit (+)');

         bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmSettlementModal')).show();
      });

      $('#confirmSettlementBtn').on('click', function() {
         const userId = $('#settle_user_id').val();
         const attDate = clampSettlementDate('#lastAttendanceDate');
         const pcDate = clampSettlementDate('#lastPettyCashDate');
         const finalAmount = Number($('#finalSettleAmountInput').val());
         const adjType = $('#settlementAdjustmentType').val();

         const $btn = $(this);
         $btn.prop('disabled', true).text('Settling...');

         $.ajax({
            url: "{{ route('um.users.settlement.confirm') }}",
            type: 'POST',
            data: {
               user_id: userId,
               last_attendance_date: attDate,
               last_petty_cash_date: pcDate,
               settlement_amount: finalAmount,
               adjustment_type: adjType,
               settlement_date: dateOffsetIso(0),
               _token: '{{ csrf_token() }}'
            },
            success: function(res) {
               $btn.prop('disabled', false).text('Confirm & Settle');
               bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmSettlementModal')).hide();
               bootstrap.Modal.getOrCreateInstance(document.getElementById('settleUserModal')).hide();
               if (typeof showAlert === 'function') showAlert('success', res.message);
               dataTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               $btn.prop('disabled', false).text('Confirm & Settle');
               const msg = xhr.responseJSON?.message || 'Failed to confirm settlement.';
               $('#settleFormError').text(msg);
               bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmSettlementModal')).hide();
            }
         });
      });

      const userFab = document.getElementById('userFab');
      if (userFab) {
         const userFabToggle = document.getElementById('userFabToggle');
         const userTools = document.getElementById('userTools');
         const uploadUsersModalEl = document.getElementById('uploadUsersModal');
         const uploadUsersModal = bootstrap.Modal.getOrCreateInstance(uploadUsersModalEl);
         const userImportForm = document.getElementById('userImportForm');
         const userImportError = document.getElementById('userImportError');
         const userFabTips = Array.from(userTools.children, el => new bootstrap.Tooltip(el, {
            container: 'body'
         }));

         function expandUserTools(open) {
            userFabToggle.setAttribute('aria-expanded', String(open));
            userTools.inert = !open;
            if (!open) userFabTips.forEach(tip => tip.hide());
         }
         userFabToggle.onclick = () => expandUserTools(userTools.inert);
         userTools.addEventListener('click', () => expandUserTools(false));
         document.addEventListener('click', event => {
            if (!userFab.contains(event.target) && !userTools.inert) expandUserTools(false);
         });
         document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !userTools.inert) {
               expandUserTools(false);
               userFabToggle.focus();
            }
         });
         document.getElementById('uploadUsersBtn').onclick = () => {
            userImportForm.reset();
            userImportError.hidden = true;
            uploadUsersModal.show();
         };
         uploadUsersModalEl.addEventListener('hidden.bs.modal', () => userFabToggle.focus());
         uploadUsersModalEl.addEventListener('hide.bs.modal', event => {
            if (userImportForm.hasAttribute('aria-busy')) event.preventDefault();
         });
         userImportForm.addEventListener('submit', async event => {
            event.preventDefault();
            if (userImportForm.hasAttribute('aria-busy')) return;
            userImportError.hidden = true;
            userImportForm.setAttribute('aria-busy', 'true');
            const submit = userImportForm.querySelector('[type="submit"]');
            submit.disabled = true;
            submit.textContent = 'Importing…';
            try {
               const response = await fetch(userImportForm.action, {
                  method: 'POST',
                  headers: {
                     'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                     'Accept': 'application/json'
                  },
                  body: new FormData(userImportForm)
               });
               const result = await response.json();
               if (!response.ok) throw new Error(result.errors?.file?.[0] || result.message || 'Import failed.');
               userImportForm.removeAttribute('aria-busy');
               uploadUsersModal.hide();
               dataTable.ajax.reload(null, false);
               if (typeof showAlert === 'function') showAlert('success', result.message);
            } catch (error) {
               userImportError.textContent = error instanceof SyntaxError ? 'Could not read the response. Refresh and retry.' : error.message;
               userImportError.hidden = false;
            } finally {
               userImportForm.removeAttribute('aria-busy');
               submit.disabled = false;
               submit.textContent = 'Import Users';
            }
         });
      }
   });
</script>
@endsection