@extends('superadmin.layouts.app')

@section('content')
<style>
   /* Active Filter Button State (Matches Attendance Monthly Sheet Filter Badge) */
   .card-edge-filter-btn.has-active-filter {
      position: relative;
      background-color: #1d4e89 !important;
      border-color: #1d4e89 !important;
      color: #ffffff !important;
   }

   .card-edge-filter-btn.has-active-filter::after {
      content: "";
      position: absolute;
      top: 5px;
      right: 5px;
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background-color: #f59e0b;
   }
</style>

<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="view-page-title mb-0"><i class="bi bi-grid text-primary me-1" aria-hidden="true"></i>Modules</h1>
            <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
               <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                  <div class="view-page-search">
                     <i class="bi bi-search" aria-hidden="true"></i>
                     <input type="text" class="form-control" id="customTableSearch" placeholder="Search modules..." aria-label="Search modules">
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
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Modules">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu">
                        <div class="input-floating-wrap mb-0">
                           <select class="form-select" id="groupFilter" aria-label="Filter by Functional Suite">
                              <option value="">All Groups</option>
                              @if(isset($groups) && count($groups) > 0)
                              @foreach($groups as $grp)
                              <option value="{{ $grp }}">{{ $grp }}</option>
                              @endforeach
                              @endif
                           </select>
                           <label class="form-label-joint" for="groupFilter">Functional Suite</label>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </header>

         <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100" id="modulesTable">
                  <thead>
                     <tr>
                        <th>Module Details</th>
                        <th class="text-center">Code</th>
                        <th>Functional Suite / Group</th>
                        <th>Dashboard Entry URL</th>
                        <th class="text-center">Status</th>
                     </tr>
                  </thead>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection

@section('scripts')
<script>
   let dataTable;

   function syncFilterIndicator() {
      const val = String($('#groupFilter').val() || '').trim();
      const hasActiveFilter = val !== '';
      const btn = $('#customFilterToggleBtn');

      btn.toggleClass('has-active-filter is-filtered', hasActiveFilter);
      btn.attr('title', hasActiveFilter ? 'Filter Active: ' + val : 'Filter Modules');
   }

   $(document).ready(function() {
      dataTable = $('#modulesTable').DataTable({
         processing: true,
         serverSide: true,
         order: [],
         ajax: {
            url: "{{ route('superadmin.modules.datatable') }}",
            data: function(d) {
               d.group_name = $('#groupFilter').val();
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
         columnDefs: [{
            targets: [1, 4],
            className: 'text-center'
         }],
         columns: [{
               data: 'module_card',
               name: 'name'
            },
            {
               data: 'short_name_badge',
               name: 'short_name'
            },
            {
               data: 'group_badge',
               name: 'group_name'
            },
            {
               data: 'dashboard_url_link',
               name: 'dashboard_url'
            },
            {
               data: 'status_badge',
               name: 'status'
            }
         ]
      });

      syncFilterIndicator();

      $('#customFilterMenu').on('click', function(e) {
         e.stopPropagation();
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(dataTable);
         OmsTableUI.bindExcel(dataTable);
         OmsTableUI.bindPdf("{{ route('superadmin.modules.export.pdf') }}", {
            group_name: '#groupFilter'
         });
         OmsTableUI.bindEdgeFilter({
            changeSelectors: '#groupFilter',
            onChange: () => {
               syncFilterIndicator();
               dataTable.ajax.reload();
            }
         });
      }

      $('#groupFilter').on('change', function() {
         syncFilterIndicator();
         if (!window.OmsTableUI) {
            dataTable.ajax.reload();
         }
      });

      $(document).on('change', '.status-toggle', function() {
         const toggle = $(this);
         const id = toggle.data('id');
         const status = toggle.is(':checked') ? 1 : 0;
         $('#nms-loader-overlay').addClass('active');

         $.ajax({
            url: "{{ route('superadmin.modules.update-status') }}",
            type: 'POST',
            data: {
               id: id,
               status: status,
               _token: '{{ csrf_token() }}'
            },
            success: function(response) {
               if (typeof showAlert === 'function') {
                  showAlert('success', response.message);
               }
               dataTable.ajax.reload(null, false);
               $('#nms-loader-overlay').removeClass('active');
            },
            error: function(xhr) {
               toggle.prop('checked', !status);
               $('#nms-loader-overlay').removeClass('active');
               formValidation.requestError(document.getElementById('modulesTable').closest('.card-soft'), xhr, 'Error updating module status.');
            }
         });
      });
   });
</script>
@endsection