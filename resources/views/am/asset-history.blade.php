@extends('am.layouts.app')

@section('content')
<style>
   #am-asset-history-table_wrapper .dt-buttons,
   #am-asset-history-table_wrapper .dataTables_filter {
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
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter History" aria-label="Filter History" aria-expanded="false" aria-controls="customFilterMenu">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                        <span class="filter-active-badge" id="historyFilterActiveCount">0</span>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                           <span class="small fw-bold text-dark">Filter History</span>
                           <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="am-history-reset-filters" style="font-size: 0.75rem;">
                              <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                           </button>
                        </div>

                        <div>
                           <label class="form-label small fw-semibold text-muted mb-1" for="am-history-action-filter">Action</label>
                           <select class="form-select form-select-sm" id="am-history-action-filter">
                              <option value="">All Actions</option>
                              @foreach($actionLabels ?? [] as $value => $label)
                              <option value="{{ $value }}">{{ $label }}</option>
                              @endforeach
                           </select>
                        </div>
                     </div>
                  </div>
               </div>

               <a class="btn btn-outline-secondary btn-sm" href="{{ route('am.assets.lifecycle.show', $asset->id) }}">
                  <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i>Lifecycle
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
      const pdfExportUrl = "{{ route('am.assets.history.export.pdf', $asset->id) }}";
      const filterSelectors = ['#am-history-action-filter'];

      function getHistoryFilters() {
         return {
            action_type: $('#am-history-action-filter').val() || ''
         };
      }

      function syncHistoryFilterIndicator() {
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
         const $badge = $('#historyFilterActiveCount');
         const $resetBtn = $('#am-history-reset-filters');

         if (activeCount > 0) {
            $btn.addClass('has-active-filters').attr('title', `Filter History (${activeCount} active)`);
            $badge.text(activeCount);
            $resetBtn.removeClass('d-none');
         } else {
            $btn.removeClass('has-active-filters').attr('title', 'Filter History');
            $badge.text('0');
            $resetBtn.addClass('d-none');
         }
      }

      const historyTable = $('#am-asset-history-table').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('am.assets.history.datatable', $asset->id) }}",
            data: function(requestData) {
               requestData.action_type = getHistoryFilters().action_type;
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

      function reloadHistoryTable() {
         syncHistoryFilterIndicator();
         historyTable.ajax.reload(null, false);
      }

      $('#customFilterMenu').on('click', function(e) {
         e.stopPropagation();
      });

      if (window.OmsTableUI) {
         OmsTableUI.bindSearch(historyTable);
         OmsTableUI.bindExcel(historyTable);
         OmsTableUI.bindPdf(pdfExportUrl, {
            action_type: '#am-history-action-filter'
         });
         OmsTableUI.bindEdgeFilter({
            changeSelectors: '#am-history-action-filter',
            onChange: reloadHistoryTable
         });
      } else {
         let searchTimer;
         $('#customTableSearch').on('keyup input', function() {
            const val = $(this).val();
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => historyTable.search(val).draw(), 250);
         });
         $('#customExcelBtn').on('click', function() {
            historyTable.button('.buttons-excel').trigger();
         });
         $('#customPdfBtn').on('click', function() {
            const params = new URLSearchParams(getHistoryFilters());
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
         $('#am-history-action-filter').on('change', reloadHistoryTable);
      }

      $('#am-history-reset-filters').on('click', function(e) {
         e.stopPropagation();
         $('#am-history-action-filter').val('');
         reloadHistoryTable();
      });

      syncHistoryFilterIndicator();
   });
</script>
@endsection