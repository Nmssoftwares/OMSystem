@extends('superadmin.layouts.app')

@section('content')
<style>
   #modulesTable_wrapper .dt-buttons,
   #modulesTable_wrapper .dataTables_filter {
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
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Modules" aria-label="Filter Modules" aria-expanded="false" aria-controls="customFilterMenu">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                        <span class="filter-active-badge" id="modulesFilterActiveCount">0</span>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                           <span class="small fw-bold text-dark">Filter Modules</span>
                           <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="modulesResetFiltersBtn" style="font-size: 0.75rem;">
                              <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                           </button>
                        </div>

                        <div>
                           <label class="form-label small fw-semibold text-muted mb-1" for="groupFilter">Functional Suite</label>
                           <select class="form-select form-select-sm" id="groupFilter" aria-label="Filter by Functional Suite">
                              <option value="">All Groups</option>
                              @if(isset($groups) && count($groups) > 0)
                              @foreach($groups as $grp)
                              <option value="{{ $grp }}">{{ $grp }}</option>
                              @endforeach
                              @endif
                           </select>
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

   $(document).ready(function() {
      const pdfExportUrl = "{{ route('superadmin.modules.export.pdf') }}";
      const filterSelectors = ['#groupFilter'];

      function getModuleFilters() {
         return {
            group_name: $('#groupFilter').val() || ''
         };
      }

      function syncFilterIndicator() {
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

         const $btn = $('#customFilterToggleBtn');
         const $badge = $('#modulesFilterActiveCount');
         const $resetBtn = $('#modulesResetFiltersBtn');

         if (activeCount > 0) {
            $btn.addClass('has-active-filters').attr('title', `Filter Modules (${activeCount} active)`);
            $badge.text(activeCount);
            $resetBtn.removeClass('d-none');
         } else {
            $btn.removeClass('has-active-filters').attr('title', 'Filter Modules');
            $badge.text('0');
            $resetBtn.addClass('d-none');
         }
      }

      dataTable = $('#modulesTable').DataTable({
         processing: true,
         serverSide: true,
         order: [],
         ajax: {
            url: "{{ route('superadmin.modules.datatable') }}",
            data: function(d) {
               d.group_name = getModuleFilters().group_name;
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

      function reloadModulesTable() {
         syncFilterIndicator();
         dataTable.ajax.reload(null, false);
      }

      $('#customFilterMenu').on('click', function(e) {
         e.stopPropagation();
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(dataTable);
         OmsTableUI.bindExcel(dataTable);
         OmsTableUI.bindPdf(pdfExportUrl, {
            group_name: '#groupFilter'
         });
         OmsTableUI.bindEdgeFilter({
            changeSelectors: '#groupFilter',
            onChange: reloadModulesTable
         });
      } else {
         let searchTimer;
         $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => dataTable.search(val).draw(), 250);
         });
         $('#customExcelBtn').on('click', function() {
            dataTable.button('.buttons-excel').trigger();
         });
         $('#customPdfBtn').on('click', function() {
            const params = new URLSearchParams(getModuleFilters());
            const query = params.toString();
            window.location.href = query ? `${pdfExportUrl}?${query}` : pdfExportUrl;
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
         $('#groupFilter').on('change', reloadModulesTable);
      }

      $('#modulesResetFiltersBtn').on('click', function(e) {
         e.stopPropagation();
         $('#groupFilter').val('');
         reloadModulesTable();
      });

      syncFilterIndicator();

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