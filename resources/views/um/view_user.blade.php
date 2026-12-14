@extends('um.layouts.app')

@section('styles')
<style>
   .um-slim-bar {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      padding: 10px 14px;
   }

   /* Inline Navbar Search */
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

   /* Compact Export Pill Group */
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

   /* Hide default DataTables top controls */
   #usersTable_wrapper .dt-buttons,
   #usersTable_wrapper .dataTables_filter {
      display: none !important;
   }

   /* Compact Modal Inputs & Module Picker */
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

   /* Dark Mode Support */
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
         <!-- Row 1: Unified Top Navbar -->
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

         <!-- Row 2: Edge-to-Edge Clean DataTable Card -->
         <div class="card-soft datatable-card shadow-sm position-relative">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100 mb-0" id="usersTable">
                  <thead>
                     <tr>
                        <th>User Details</th>
                        <th>Company</th>
                        <th>Contact Info</th>
                        <th>Daily Wage</th>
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
                  <input type="number" step="1" min="1" class="form-control" name="current_wage" id="modal_current_wage" placeholder=" " required>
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
                        <th class="py-2 pe-3">Date & Time</th>
                     </tr>
                  </thead>
                  <tbody id="wageHistoryTableBody">
                     <!-- Dynamically loaded via AJAX -->
                  </tbody>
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
               <div id="modulesContainer">
                  <!-- Dynamically Loaded Modules via AJAX -->
               </div>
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
@endsection

@section('scripts')
<script>
   let dataTable;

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
               columns: [0, 1, 2, 3, 4],
               format: {
                  body: function(data, row, column) {
                     if (column === 4) {
                        return /checked/i.test(data || '') ? 'Active' : 'Inactive';
                     }
                     return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }],
         columns: [{
               data: 'user_details',
               name: 'first_name'
            },
            {
               data: 'company_name',
               name: 'company_id',
               orderable: false,
               searchable: false
            },
            {
               data: 'contact_info',
               name: 'phone'
            },
            {
               data: 'daily_wage',
               name: 'current_wage'
            },
            {
               data: 'status_badge',
               name: 'status',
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

      // Custom Navbar Search -> DataTable Search
      let searchTimer;
      $('#customTableSearch').on('keyup input', function() {
         const val = $(this).val();
         clearTimeout(searchTimer);
         searchTimer = setTimeout(() => {
            dataTable.search(val).draw();
         }, 250);
      });

      // Custom Navbar Excel & PDF Triggers
      $('#customExcelBtn').on('click', function() {
         dataTable.button('.buttons-excel').trigger();
      });

      $('#customPdfBtn').on('click', function() {
         let role = "{{ $role ?? 3 }}";
         window.location.href = "{{ route('um.users.export.pdf') }}?role=" + role;
      });

      // Modal Password Show/Hide Toggle
      $('#toggleModalPwdBtn').on('click', function() {
         const $pwd = $('#modal_password');
         const isPwd = $pwd.attr('type') === 'password';
         $pwd.attr('type', isPwd ? 'text' : 'password');
         $(this).find('i').toggleClass('bi-eye bi-eye-slash');
      });

      // Status Toggle AJAX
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

      // 1. Open Change Password Modal
      $(document).on('click', '.changePasswordBtn', function() {
         let userId = $(this).data('userid');
         $('#modal_user_id').val(userId);
         $('#modal_password').val('').attr('type', 'password');
         $('#toggleModalPwdBtn i').removeClass('bi-eye-slash').addClass('bi-eye');
         $('#modal_password_error').html('');
      });

      // Submit Password Change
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

      // 2. Open Update Wage Modal
      $(document).on('click', '.updateWageBtn', function() {
         let userId = $(this).data('userid');
         let wage = parseInt($(this).data('wage')) || 0;
         $('#wage_user_id').val(userId);
         $('#modal_current_wage').val(wage);
         $('#modal_wage_error').html('');
      });

      // Submit Wage Update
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

      // 3. Open Wage History Logs Modal & Load via AJAX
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
                  let logs = response.logs;
                  let rows = '';
                  if (logs.length > 0) {
                     $.each(logs, function(i, log) {
                        let adminName = log.admin ? (log.admin.first_name + ' ' + (log.admin.last_name || '')) : 'System / Admin';
                        let d = new Date(log.created_at);
                        let day = String(d.getDate()).padStart(2, '0');
                        let months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
                        let month = months[d.getMonth()];
                        let year = d.getFullYear();
                        let hours = String(d.getHours()).padStart(2, '0');
                        let minutes = String(d.getMinutes()).padStart(2, '0');
                        let formattedDate = `${day}-${month}-${year} ${hours}:${minutes}`;

                        rows += `<tr>
                           <td class="ps-3"><span class="text-danger fw-semibold">₹ ${parseFloat(log.old_wage).toFixed(0)}</span></td>
                           <td><span class="text-success fw-semibold">₹ ${parseFloat(log.new_wage).toFixed(0)}</span></td>
                           <td>${adminName}</td>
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

      // 4. Open Manage Modules Modal & Load Modules via AJAX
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
                  let grouped = response.groupedModules;
                  let userModules = response.userModules;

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
                                 <i class="${mod.icon || 'bi bi-app'} text-primary me-1"></i> ${mod.name}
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
                                 <span class="fw-bold small text-dark mb-0">${groupName}</span>
                                 <div class="form-check mb-0">
                                    <input class="form-check-input user-group-master-switch" type="checkbox" id="user_grp_${groupSlug}" data-group="${groupSlug}" ${isAllGroupChecked ? 'checked' : ''} title="Toggle Entire Group">
                                 </div>
                              </div>
                              <div class="card-body p-2">
                                 ${groupModulesHtml}
                              </div>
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

      // Group master switch toggle
      $(document).on('change', '.user-group-master-switch', function() {
         const groupSlug = $(this).data('group');
         const isChecked = $(this).is(':checked');
         const $items = $('.user-group-item-' + groupSlug);
         $items.prop('checked', isChecked);
         $items.closest('.um-mod-item').toggleClass('checked', isChecked);
      });

      // Individual module checkbox change -> sync group switch & item highlight
      $(document).on('change', '#modulesContainer .module-checkbox', function() {
         const groupSlug = $(this).data('group');
         const total = $('.user-group-item-' + groupSlug).length;
         const checked = $('.user-group-item-' + groupSlug + ':checked').length;
         $('#user_grp_' + groupSlug).prop('checked', total === checked);
         $(this).closest('.um-mod-item').toggleClass('checked', $(this).is(':checked'));
      });

      // Select All / Deselect All inside User Modules Modal
      $('#userModalSelectAll').on('click', function() {
         $('#modulesContainer .module-checkbox, .user-group-master-switch').prop('checked', true);
         $('#modulesContainer .um-mod-item').addClass('checked');
      });

      $('#userModalDeselectAll').on('click', function() {
         $('#modulesContainer .module-checkbox, .user-group-master-switch').prop('checked', false);
         $('#modulesContainer .um-mod-item').removeClass('checked');
      });

      // Submit Manage Modules Form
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
   });
</script>
@endsection