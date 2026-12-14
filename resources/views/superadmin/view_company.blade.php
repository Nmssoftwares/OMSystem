@extends('superadmin.layouts.app')

@section('content')
<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="view-page-title mb-0"><i class="bi bi-buildings text-primary me-1" aria-hidden="true"></i>Companies</h1>
            <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
               <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                  <div class="view-page-search">
                     <i class="bi bi-search" aria-hidden="true"></i>
                     <input type="text" class="form-control" id="customTableSearch" placeholder="Search company or admin..." aria-label="Search companies">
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
               <a href="{{ route('superadmin.companies.create') }}" title="Add New Company" class="btn view-page-action"><i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add New Company</a>
            </div>
         </header>

         <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100" id="companiesTable">
                  <thead>
                     <tr>
                        <th>Company Details</th>
                        <th>Admin Name</th>
                        <th>Admin Email</th>
                        <th class="text-center">Admin Phone</th>
                        <th class="text-center">Total Users</th>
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

<!-- Password Reset Modal -->
<div class="modal fade" id="changePasswordModal" tabindex="-1" aria-labelledby="changePasswordModalTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="passwordModalForm" novalidate>
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-key fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="changePasswordModalTitle">Reset Admin Password</h5>
                     <small class="text-muted">Set a new login password for this company admin account.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4">
               <input type="hidden" id="userId">

               <div class="mb-3">
                  <div class="d-flex align-items-center gap-2">
                     <div class="w-100">
                        <div class="input-floating-wrap">
                           <input type="password" class="form-control" id="password" name="password" placeholder=" " required>
                           <label for="password" class="form-label-joint">New Password* (min 6 chars)</label>
                        </div>
                     </div>
                     <button type="button" class="btn btn-outline-secondary toggle-modal-password d-flex align-items-center justify-content-center" data-target="#password" aria-label="Show or hide new password" style="height: 38px; width: 42px; border-radius: 8px; flex-shrink: 0;">
                        <i class="bi bi-eye fs-6" aria-hidden="true"></i>
                     </button>
                  </div>
               </div>

               <div class="mb-0">
                  <div class="d-flex align-items-center gap-2">
                     <div class="w-100">
                        <div class="input-floating-wrap">
                           <input type="password" class="form-control" id="confirm_password" name="confirm_password" placeholder=" " required>
                           <label for="confirm_password" class="form-label-joint">Confirm Password*</label>
                        </div>
                     </div>
                     <button type="button" class="btn btn-outline-secondary toggle-modal-password d-flex align-items-center justify-content-center" data-target="#confirm_password" aria-label="Show or hide password confirmation" style="height: 38px; width: 42px; border-radius: 8px; flex-shrink: 0;">
                        <i class="bi bi-eye fs-6" aria-hidden="true"></i>
                     </button>
                  </div>
               </div>
            </div>

            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn" id="updatePasswordBtn" style="background-color: #334e68; color: #fff;">Update Password</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- Manage Modules Modal -->
<div class="modal fade" id="changeCompanyModule" tabindex="-1" aria-labelledby="changeCompanyModuleTitle" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered modal-lg">
      <div class="modal-content">
         <div class="modal-header">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-grid-3x3-gap fs-5"></i>
               </div>
               <div>
                  <h5 class="modal-title" id="changeCompanyModuleTitle">Manage Subscribed Modules</h5>
                  <small class="text-muted">Configure active groups and features for this company.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <input type="hidden" id="company_id">
         </div>
         <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
               <span class="text-muted small">Select or toggle features:</span>
               <div class="d-flex flex-wrap gap-2">
                  <button type="button" class="btn btn-outline-primary" id="modalSelectAll">Select All</button>
                  <button type="button" class="btn btn-outline-secondary" id="modalDeselectAll">Deselect All</button>
               </div>
            </div>
            <div id="moduleCheckboxContainer"></div>
            <small class="text-danger error d-block mt-2" id="modules_modal_error"></small>
         </div>
         <div class="modal-footer">
            <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button class="btn" id="saveModules" style="background-color: #334e68; color: #fff;">Save Changes</button>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
<script>
   let dataTable;

   $(document).ready(function() {
      dataTable = $('#companiesTable').DataTable({
         processing: true,
         serverSide: true,
         ajax: "{{ route('superadmin.companies.datatable') }}",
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
         columnDefs: [{
            targets: [3, 4, 5, 6],
            className: 'text-center'
         }],
         columns: [{
               data: 'company_info',
               name: 'company_name'
            },
            {
               data: 'admin_name',
               name: 'users.first_name'
            },
            {
               data: 'admin_email',
               name: 'users.email'
            },
            {
               data: 'admin_phone',
               name: 'users.phone'
            },
            {
               data: 'users_count',
               name: 'users_count',
               searchable: false
            },
            {
               data: 'status_badge',
               name: 'status'
            },
            {
               data: 'action',
               name: 'action',
               orderable: false,
               searchable: false
            }
         ]
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(dataTable);
         OmsTableUI.bindExcel(dataTable);
         OmsTableUI.bindPdf("{{ route('superadmin.companies.export.pdf') }}");
      }

      $(document).on('change', '.company-status-toggle', function() {
         const toggle = $(this);
         const id = toggle.data('id');
         const status = toggle.is(':checked') ? 1 : 0;

         $.ajax({
            url: "{{ route('superadmin.companies.update-status') }}",
            type: "POST",
            data: {
               id: id,
               status: status,
               _token: "{{ csrf_token() }}"
            },
            success: function(response) {
               if (typeof showAlert === 'function') showAlert('success', response.message);
               dataTable.ajax.reload(null, false);
            },
            error: function(xhr) {
               toggle.prop('checked', !status);
               if (typeof formValidation !== 'undefined') {
                  formValidation.requestError(document.getElementById('companiesTable').closest('.card-soft'), xhr, 'Error updating status.');
               }
            }
         });
      });

      $('#password, #confirm_password').on('input', function() {
         $(this).removeClass('is-invalid');
         $('#' + $(this).attr('id') + '_error').html('');
      });

      $(document).on('click', '.changePasswordBtn', function() {
         $('#userId').val($(this).data('userid'));
         $('#password, #confirm_password').val('').removeClass('is-invalid');
         $('.error').html('');
         $('#password, #confirm_password').attr('type', 'password');
         $('.toggle-modal-password i').removeClass('bi-eye-slash').addClass('bi-eye');
      });

      $('#passwordModalForm').on('submit', function(e) {
         e.preventDefault();
         const form = this;
         if (!formValidation.validate(form)) return;
         let isValid = true;
         $('.error').html('');
         $('#password, #confirm_password').removeClass('is-invalid');

         const password = $('#password').val();
         const confirmPassword = $('#confirm_password').val();

         if (!password) {
            $('#password_error').html('Password is required.');
            $('#password').addClass('is-invalid');
            isValid = false;
         } else if (password.length < 6) {
            $('#password_error').html('Password must be at least 6 characters.');
            $('#password').addClass('is-invalid');
            isValid = false;
         }

         if (!confirmPassword) {
            $('#confirm_password_error').html('Confirm Password is required.');
            $('#confirm_password').addClass('is-invalid');
            isValid = false;
         } else if (password !== confirmPassword) {
            $('#confirm_password_error').html('Confirm Password must match New Password.');
            $('#confirm_password').addClass('is-invalid');
            isValid = false;
         }

         if (!isValid) return;

         const btn = $('#updatePasswordBtn');
         btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Updating...');
         $('#nms-loader-overlay').addClass('active');

         $.ajax({
            url: "{{ route('superadmin.companies.reset.password') }}",
            type: "POST",
            data: {
               id: $('#userId').val(),
               password: password,
               confirm_password: confirmPassword,
               _token: "{{ csrf_token() }}"
            },
            success: function(response) {
               btn.prop('disabled', false).text('Update Password');
               $('#nms-loader-overlay').removeClass('active');
               $('#changePasswordModal').modal('hide');
               if (typeof showAlert === 'function') showAlert('success', response.message);
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Update Password');
               $('#nms-loader-overlay').removeClass('active');
               formValidation.requestError(form, xhr, 'Error updating password.');
            }
         });
      });
   });

   function changeCompanyModuleBtn(companyId) {
      $('#company_id').val(companyId);
      $('#modules_modal_error').html('');
      $('#nms-loader-overlay').addClass('active');
      $('#moduleCheckboxContainer').html('<div class="text-center py-4 text-muted small"><span class="spinner-border spinner-border-sm me-1"></span>Loading modules...</div>');
      $('#changeCompanyModule').modal('show');

      $.ajax({
         url: "{{ route('superadmin.companies.get.modules') }}",
         type: "POST",
         data: {
            company_id: companyId,
            _token: "{{ csrf_token() }}"
         },
         success: function(response) {
            let html = '<div class="row g-3">';
            $.each(response.groupedModules, function(groupName, modules) {
               const groupSlug = groupName.toLowerCase().replace(/[^a-z0-9]/g, '-');
               let groupModulesHtml = '';
               let totalGroupItems = modules.length;
               let checkedGroupItems = 0;

               modules.forEach(function(m) {
                  const isChecked = response.assignedModules.includes(m.id);
                  if (isChecked) checkedGroupItems++;

                  groupModulesHtml += `
                     <div class="p-2 border rounded d-flex align-items-center justify-content-between bg-white mb-1">
                        <label class="form-check-label small fw-medium text-dark mb-0" for="modal_mod_${m.id}" style="cursor: pointer;">
                           <i class="${m.icon || 'bi bi-app'} text-primary me-1"></i> ${m.name}
                        </label>
                        <div class="form-check mb-0">
                           <input class="form-check-input modal-mod-checkbox modal-group-item-${groupSlug}" type="checkbox" name="modal_modules[]" value="${m.id}" id="modal_mod_${m.id}" data-group="${groupSlug}" ${isChecked ? 'checked' : ''}>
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
                              <input class="form-check-input modal-group-master-switch" type="checkbox" id="modal_grp_${groupSlug}" data-group="${groupSlug}" ${isAllGroupChecked ? 'checked' : ''} title="Toggle Entire Group">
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
            $('#moduleCheckboxContainer').html(html);
            $('#nms-loader-overlay').removeClass('active');
         },
         error: function() {
            $('#nms-loader-overlay').removeClass('active');
            $('#moduleCheckboxContainer').html('<div class="text-danger text-center py-3">Failed to load module details.</div>');
         }
      });
   }

   $(document).on('change', '.modal-group-master-switch', function() {
      const groupSlug = $(this).data('group');
      const isChecked = $(this).is(':checked');
      $('.modal-group-item-' + groupSlug).prop('checked', isChecked);
   });

   $(document).on('change', '.modal-mod-checkbox', function() {
      const groupSlug = $(this).data('group');
      const total = $('.modal-group-item-' + groupSlug).length;
      const checked = $('.modal-group-item-' + groupSlug + ':checked').length;
      $('#modal_grp_' + groupSlug).prop('checked', total === checked);
   });

   $('#modalSelectAll').on('click', function() {
      $('.modal-mod-checkbox, .modal-group-master-switch').prop('checked', true);
   });
   $('#modalDeselectAll').on('click', function() {
      $('.modal-mod-checkbox, .modal-group-master-switch').prop('checked', false);
   });

   $('#saveModules').on('click', function() {
      const modal = document.getElementById('changeCompanyModule');
      formValidation.clear(modal);
      const companyId = $('#company_id').val();
      let modules = [];
      $('input[name="modal_modules[]"]:checked').each(function() {
         modules.push($(this).val());
      });

      if (modules.length === 0) {
         formValidation.formError(modal, 'Modules must include at least one selection.');
         return;
      }

      const btn = $(this);
      btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
      $('#nms-loader-overlay').addClass('active');

      $.ajax({
         url: "{{ route('superadmin.companies.update.modules') }}",
         type: "POST",
         data: {
            company_id: companyId,
            modules: modules,
            _token: "{{ csrf_token() }}"
         },
         success: function(response) {
            btn.prop('disabled', false).text('Save Changes');
            $('#changeCompanyModule').modal('hide');
            if (typeof showAlert === 'function') showAlert('success', response.message);
            dataTable.ajax.reload(null, false);
            $('#nms-loader-overlay').removeClass('active');
         },
         error: function(xhr) {
            btn.prop('disabled', false).text('Save Changes');
            formValidation.requestError(modal, xhr, 'Error updating modules.');
            $('#nms-loader-overlay').removeClass('active');
         }
      });
   });

   $(document).on('click', '.toggle-modal-password', function() {
      const targetId = $(this).data('target');
      const targetField = $(targetId);
      const isPassword = targetField.attr('type') === 'password';
      targetField.attr('type', isPassword ? 'text' : 'password');
      $(this).find('i').toggleClass('bi-eye bi-eye-slash');
   });
</script>
@endsection