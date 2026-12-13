@extends('am.layouts.app')

@section('content')
<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
               <h1 class="view-page-title mb-1">
                  <i class="bi bi-clock-history text-primary me-1" aria-hidden="true"></i>
                  {{ $asset->asset_name }} — History
               </h1>
               <div class="small text-body-secondary">
                  Code: <strong>{{ $asset->asset_code ?? 'N/A' }}</strong>
                  @if($asset->serial_number)
                  <span class="ms-2">&middot; Serial: <strong>{{ $asset->serial_number }}</strong></span>
                  @endif
                  @if($asset->trashed())
                  <span class="badge bg-secondary ms-2">Archived</span>
                  @endif
               </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
               <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                  <div class="view-page-search">
                     <i class="bi bi-search" aria-hidden="true"></i>
                     <input type="text" class="form-control" id="customTableSearch" placeholder="Search history..." aria-label="Search history">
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
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter History">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu">
                        <label class="form-label small fw-semibold text-muted mb-1" for="am-history-action-filter">Filter by Action:</label>
                        <select class="form-select" id="am-history-action-filter">
                           <option value="">All Actions</option>
                           @foreach($actionLabels ?? [] as $value => $label)
                           <option value="{{ $value }}">{{ $label }}</option>
                           @endforeach
                        </select>
                     </div>
                  </div>
               </div>

               <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.assets.lifecycle.show', $asset->id) }}">
                  <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Lifecycle
               </a>
               <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.assets.index') }}">
                  <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back to Assets
               </a>
            </div>
         </header>

         <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
            <div class="table-responsive">
               <table class="table table-hover align-middle w-100" id="am-asset-history-table">
                  <thead>
                     <tr>
                        <th>Date</th>
                        <th>Action</th>
                        <th class="text-center">Units</th>
                        <th>Worker / Site</th>
                        <th>By</th>
                        <th>Notes</th>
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
   jQuery(function($) {
      const historyTable = $('#am-asset-history-table').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('am.assets.history.datatable', $asset->id) }}",
            data: function(requestData) {
               requestData.action_type = $('#am-history-action-filter').val();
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
                  body: function(data) {
                     return data ? data.replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }],
         columns: [{
               data: 'date_col',
               name: 'occurred_on'
            },
            {
               data: 'action_badge',
               name: 'action_type'
            },
            {
               data: 'qty_col',
               name: 'qty',
               className: 'text-center'
            },
            {
               data: 'holder_site_col',
               name: 'user_id',
               orderable: false
            },
            {
               data: 'performer_col',
               name: 'performed_by',
               orderable: false
            },
            {
               data: 'notes_col',
               name: 'condition_note'
            }
         ]
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(historyTable);
         OmsTableUI.bindExcel(historyTable);
         OmsTableUI.bindPdf("{{ route('am.assets.history.export.pdf', $asset->id) }}", {
            action_type: '#am-history-action-filter'
         });
         OmsTableUI.bindEdgeFilter({
            changeSelectors: '#am-history-action-filter',
            onChange: () => historyTable.ajax.reload()
         });
      } else {
         $('#am-history-action-filter').on('change', function() {
            historyTable.ajax.reload();
         });
      }
   });
</script>
@endsection