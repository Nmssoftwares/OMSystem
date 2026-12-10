@extends('superadmin.layouts.app')

@section('content')
<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="view-page-title mb-0"><i class="bi bi-grid text-primary me-1" aria-hidden="true"></i>Modules</h1>
            <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
               <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2" data-table-toolbar="mounted">
                  <div class="card-edge-filter-wrap">
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Modules">
                        <i class="bi bi-funnel-fill fs-5"></i>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu">
                        <label class="form-label small fw-semibold text-muted mb-1">Filter by Functional Suite:</label>
                        <select class="form-select" id="groupFilter">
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
         </header>
         <div class="card-soft datatable-card shadow-sm position-relative">

            <div class="table-responsive">
               <table class="table table-hover align-middle w-100" id="modulesTable">
                  <thead>
                     <tr>
                        <th>Module Details</th>
                        <th class="text-center">Code</th>
                        <th>Functional Suite / Group</th>
                        <th>Dashboard Entry URL</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Active Toggle</th>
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
         initComplete: function() {
            if (window.OmsTableUI) {
               OmsTableUI.mountToolbar(this.api());
            }
         },
         buttons: [{
            extend: 'excel',
            text: 'Excel',
            className: 'buttons-excel dt-button',
            exportOptions: {
               columns: [0, 1, 2, 3, 4],
               format: {
                  body: function(data, row, column, node) {
                     return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }, {
            extend: 'pdf',
            text: 'PDF',
            className: 'buttons-pdf dt-button'
         }],
         columnDefs: [{
            targets: [1, 4, 5],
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
         OmsTableUI.bindPdf("{{ route('superadmin.modules.export.pdf') }}", {
            group_name: '#groupFilter'
         }, '.buttons-pdf');

         OmsTableUI.bindEdgeFilter({
            changeSelectors: '#groupFilter',
            onChange: () => dataTable.ajax.reload()
         });
      }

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