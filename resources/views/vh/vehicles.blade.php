@extends('shared.layouts.app')

@section('styles')
<style>
   #vehiclesTable_wrapper .dt-buttons,
   #vehiclesTable_wrapper .dataTables_filter {
      display: none !important;
   }

   .vh-mini-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
      gap: 12px;
   }

   .vh-mini-card {
      background: #ffffff;
      padding: 14px 16px;
      border-radius: 12px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-left: 4px solid #1d3557;
   }

   .vh-mini-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .vh-mini-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .vh-mini-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .vh-mini-lbl {
      font-size: 0.72rem;
      font-weight: 700;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
   }

   .vh-mini-val {
      font-size: 1.35rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.2;
      margin-top: 2px;
      font-variant-numeric: tabular-nums;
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

   [data-theme="dark"] .vh-mini-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .vh-mini-val {
      color: #f8fafc;
   }

   [data-theme="dark"] .card-edge-filter-btn .filter-active-badge {
      box-shadow: 0 0 0 2px #1e293b;
   }
</style>
@endsection

@section('content')
<section class="section">
   <div class="row">
      <div class="col-lg-12">
         <!-- Unified Top Header with Search, Export, Edge Filter & Add CTA -->
         <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="view-page-title mb-0">
               <i class="bi bi-truck text-primary me-1" aria-hidden="true"></i>Vehicles Master
            </h1>
            <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
               <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                  <div class="view-page-search">
                     <i class="bi bi-search" aria-hidden="true"></i>
                     <input type="text" class="form-control" id="customTableSearch" placeholder="Search vehicle, type, RC..." aria-label="Search vehicles">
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

                  <!-- Edge Filter Dropdown -->
                  <div class="card-edge-filter-wrap">
                     <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Vehicles" aria-label="Filter Vehicles" aria-expanded="false" aria-controls="customFilterMenu">
                        <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                        <span class="filter-active-badge" id="filterActiveCount">0</span>
                     </button>
                     <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                           <span class="small fw-bold text-dark">Filter Vehicles</span>
                           <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="resetVehicleFiltersBtn" style="font-size: 0.75rem;">
                              <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                           </button>
                        </div>

                        <div class="mb-2">
                           <label class="form-label small fw-semibold text-muted mb-1" for="filterOwnership">Ownership</label>
                           <select class="form-select form-select-sm" id="filterOwnership">
                              <option value="">All Ownership</option>
                              @foreach($ownershipTypes ?? [] as $key => $label)
                              <option value="{{ $key }}">{{ $label }}</option>
                              @endforeach
                           </select>
                        </div>

                        <div class="mb-2">
                           <label class="form-label small fw-semibold text-muted mb-1" for="filterMeterType">Meter Type</label>
                           <select class="form-select form-select-sm" id="filterMeterType">
                              <option value="">All Meter Types</option>
                              @foreach($meterTypes ?? [] as $key => $label)
                              <option value="{{ $key }}">{{ $label }}</option>
                              @endforeach
                           </select>
                        </div>

                        <div>
                           <label class="form-label small fw-semibold text-muted mb-1" for="filterStatus">Status</label>
                           <select class="form-select form-select-sm" id="filterStatus">
                              <option value="">All Status</option>
                              <option value="1">Active</option>
                              <option value="0">Inactive</option>
                           </select>
                        </div>
                     </div>
                  </div>
               </div>

               <button type="button" title="Add Vehicle" class="btn view-page-action" id="openAddVehicleModalBtn">
                  <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Vehicle
               </button>
            </div>
         </header>

         <!-- Vehicles Table -->
         <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
            <div class="table-responsive">
               <table id="vehiclesTable" class="table table-hover align-middle w-100 mb-0">
                  <thead>
                     <tr>
                        <th style="width: 45px;">#</th>
                        <th>Vehicle</th>
                        <th>Ownership</th>
                        <th>Meter</th>
                        <th>Assignment</th>
                        <th>Doc Expiry</th>
                        <th class="text-center" style="width: 95px;">Status</th>
                        <th class="text-center" style="width: 110px;">Action</th>
                     </tr>
                  </thead>
                  <tbody></tbody>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>

<!-- Add / Edit Vehicle Modal -->
<div class="modal fade" id="vehicleModal" tabindex="-1" aria-labelledby="vehicleModalLabel" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
      <div class="modal-content border-0 shadow">
         <form id="vehicleForm" class="d-flex flex-column overflow-hidden" style="max-height: calc(100vh - 2rem);" novalidate>
            @csrf
            <input type="hidden" id="vehicleId" name="vehicle_id">
            <div class="modal-header bg-light border-bottom py-3">
               <div class="d-flex align-items-center gap-2">
                  <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                     <i class="bi bi-truck fs-5" aria-hidden="true"></i>
                  </div>
                  <div>
                     <h5 class="modal-title fw-bold mb-0" id="vehicleModalLabel">Add Vehicle</h5>
                     <small class="text-muted">Configure ownership, meter unit (KM/HRS), site &amp; compliance dates.</small>
                  </div>
               </div>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
               <div class="row g-3">
                  <div class="col-md-4">
                     <label for="vehicleNumber" class="form-label small fw-semibold">Vehicle / Reg. No <span class="text-danger">*</span></label>
                     <input type="text" class="form-control form-control-sm text-uppercase" id="vehicleNumber" name="vehicle_number" placeholder="e.g. GJ06AB1234" required>
                     <small class="text-danger error mt-1 d-block" id="vehicle_number_error"></small>
                  </div>
                  <div class="col-md-4">
                     <label for="vehicleType" class="form-label small fw-semibold">Vehicle / Machine Type <span class="text-danger">*</span></label>
                     <input type="text" class="form-control form-control-sm" id="vehicleType" name="vehicle_type" list="vhTypeSuggestions" placeholder="Truck, Dumper, JCB..." required>
                     <datalist id="vhTypeSuggestions">
                        <option value="Truck">
                        <option value="Dumper">
                        <option value="JCB / Excavator">
                        <option value="Transit Mixer">
                        <option value="Pickup / Car">
                        <option value="Two-Wheeler">
                     </datalist>
                     <small class="text-danger error mt-1 d-block" id="vehicle_type_error"></small>
                  </div>
                  <div class="col-md-4">
                     <label for="makeModel" class="form-label small fw-semibold">Make / Model</label>
                     <input type="text" class="form-control form-control-sm" id="makeModel" name="make_model" placeholder="e.g. Tata Signa / JCB 3DX">
                     <small class="text-danger error mt-1 d-block" id="make_model_error"></small>
                  </div>

                  <!-- Ownership & Meter Type -->
                  <div class="col-md-6">
                     <label for="ownershipType" class="form-label small fw-semibold">Ownership <span class="text-danger">*</span></label>
                     <select class="form-select form-select-sm" id="ownershipType" name="ownership_type" required>
                        <option value="owned">Owned</option>
                        <option value="rented">Rented / Hired</option>
                     </select>
                     <small class="text-danger error mt-1 d-block" id="ownership_type_error"></small>
                  </div>
                  <div class="col-md-6">
                     <label for="meterType" class="form-label small fw-semibold">Meter Type <span class="text-danger">*</span></label>
                     <select class="form-select form-select-sm" id="meterType" name="meter_type" required>
                        <option value="km">Odometer (KM)</option>
                        <option value="hrs">Hour Meter (HRS)</option>
                     </select>
                     <small class="text-danger error mt-1 d-block" id="meter_type_error"></small>
                  </div>

                  <!-- Optional Rented Fields -->
                  <div class="col-md-4 rented-only-field d-none">
                     <label for="vendorName" class="form-label small fw-semibold">Vendor / Owner Name</label>
                     <input type="text" class="form-control form-control-sm" id="vendorName" name="vendor_name" placeholder="Optional">
                     <small class="text-danger error mt-1 d-block" id="vendor_name_error"></small>
                  </div>
                  <div class="col-md-4 rented-only-field d-none">
                     <label for="rentAmount" class="form-label small fw-semibold">Rent Rate (&#8377;)</label>
                     <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="rentAmount" name="rent_amount" placeholder="Optional">
                     <small class="text-danger error mt-1 d-block" id="rent_amount_error"></small>
                  </div>
                  <div class="col-md-4 rented-only-field d-none">
                     <label for="rentCycle" class="form-label small fw-semibold">Rent Cycle</label>
                     <select class="form-select form-select-sm" id="rentCycle" name="rent_cycle">
                        <option value="">Select Cycle</option>
                        <option value="daily">Daily</option>
                        <option value="monthly">Monthly</option>
                     </select>
                     <small class="text-danger error mt-1 d-block" id="rent_cycle_error"></small>
                  </div>

                  <!-- Meter Readings -->
                  <div class="col-md-6">
                     <label for="openingMeter" class="form-label small fw-semibold">Opening Reading (<span class="vh-unit-label">KM</span>)</label>
                     <input type="number" step="any" min="0" class="form-control form-control-sm" id="openingMeter" name="opening_meter" placeholder="Optional">
                     <small class="text-danger error mt-1 d-block" id="opening_meter_error"></small>
                  </div>
                  <div class="col-md-6">
                     <label for="currentMeter" class="form-label small fw-semibold">Current Reading (<span class="vh-unit-label">KM</span>)</label>
                     <input type="number" step="any" min="0" class="form-control form-control-sm" id="currentMeter" name="current_meter" placeholder="Optional">
                     <small class="text-danger error mt-1 d-block" id="current_meter_error"></small>
                  </div>

                  <!-- Site & Driver Assignment -->
                  <div class="col-md-6">
                     <label for="projectId" class="form-label small fw-semibold">Assigned Project Site</label>
                     <select class="form-select form-select-sm" id="projectId" name="project_id">
                        <option value="">Unassigned</option>
                        @foreach($projects ?? [] as $proj)
                        <option value="{{ $proj->id }}">{{ $proj->project_name }}</option>
                        @endforeach
                     </select>
                     <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                  </div>
                  <div class="col-md-6">
                     <label for="assignedDriverId" class="form-label small fw-semibold">Assigned Driver / Operator</label>
                     <select class="form-select form-select-sm" id="assignedDriverId" name="assigned_driver_id">
                        <option value="">Unassigned</option>
                        @foreach($drivers ?? [] as $drv)
                        @php $dName = trim(($drv->first_name ?? '') . ' ' . ($drv->last_name ?? '')); @endphp
                        <option value="{{ $drv->id }}">{{ $drv->employee_code ? '[' . $drv->employee_code . '] ' : '' }}{{ $dName }}</option>
                        @endforeach
                     </select>
                     <small class="text-danger error mt-1 d-block" id="assigned_driver_id_error"></small>
                  </div>

                  <!-- RC & Document Expiry -->
                  <div class="col-md-3">
                     <label for="rcNumber" class="form-label small fw-semibold">RC Number</label>
                     <input type="text" class="form-control form-control-sm" id="rcNumber" name="rc_number" placeholder="Optional">
                     <small class="text-danger error mt-1 d-block" id="rc_number_error"></small>
                  </div>
                  <div class="col-md-3">
                     <label for="insuranceExpiry" class="form-label small fw-semibold">Insurance Expiry</label>
                     <input type="date" class="form-control form-control-sm" id="insuranceExpiry" name="insurance_expiry" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                     <small class="text-danger error mt-1 d-block" id="insurance_expiry_error"></small>
                  </div>
                  <div class="col-md-3">
                     <label for="fitnessExpiry" class="form-label small fw-semibold">Fitness Expiry</label>
                     <input type="date" class="form-control form-control-sm" id="fitnessExpiry" name="fitness_expiry" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                     <small class="text-danger error mt-1 d-block" id="fitness_expiry_error"></small>
                  </div>
                  <div class="col-md-3">
                     <label for="pucExpiry" class="form-label small fw-semibold">PUC Expiry</label>
                     <input type="date" class="form-control form-control-sm" id="pucExpiry" name="puc_expiry" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                     <small class="text-danger error mt-1 d-block" id="puc_expiry_error"></small>
                  </div>

                  <div class="col-md-4">
                     <label for="vehicleStatus" class="form-label small fw-semibold">Status</label>
                     <select class="form-select form-select-sm" id="vehicleStatus" name="status">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                     </select>
                  </div>
                  <div class="col-md-8">
                     <label for="vehicleNotes" class="form-label small fw-semibold">Notes</label>
                     <input type="text" class="form-control form-control-sm" id="vehicleNotes" name="notes" placeholder="Optional remarks">
                     <small class="text-danger error mt-1 d-block" id="notes_error"></small>
                  </div>
               </div>
            </div>
            <div class="modal-footer bg-light">
               <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
               <button type="submit" class="btn btn-primary btn-sm px-3" id="saveVehicleBtn">Save Vehicle</button>
            </div>
         </form>
      </div>
   </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteVehicleModal" tabindex="-1" aria-labelledby="deleteVehicleModalLabel" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header bg-light border-bottom py-3">
            <div class="d-flex align-items-center gap-2">
               <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                  <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
               </div>
               <div>
                  <h5 class="modal-title fw-bold mb-0" id="deleteVehicleModalLabel">Delete Vehicle Record?</h5>
                  <small class="text-muted">This action cannot be undone.</small>
               </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <div class="modal-body p-3 p-md-4">
            <p class="text-muted mb-0">This vehicle record will be deleted permanently.</p>
            <input type="hidden" id="deleteVehicleId">
         </div>
         <div class="modal-footer bg-light py-2">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteVehicleBtn">Yes, Delete</button>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
<script>
   document.addEventListener('DOMContentLoaded', function() {
      const modalEl = document.getElementById('vehicleModal');
      const modal = new bootstrap.Modal(modalEl);
      const deleteModalEl = document.getElementById('deleteVehicleModal');
      const deleteModal = new bootstrap.Modal(deleteModalEl);
      const form = document.getElementById('vehicleForm');
      const filterSelectors = ['#filterOwnership', '#filterMeterType', '#filterStatus'];

      function formatMeterInputValue(val) {
         if (val === null || val === undefined || String(val).trim() === '') {
            return '';
         }
         const num = Number(val);
         if (Number.isNaN(num)) {
            return '';
         }
         return String(num);
      }

      function clearFormState() {
         $(form).find('.error').html('');
         $(form).find('.form-control, .form-select').removeClass('is-invalid');
         if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
            formValidation.clear(form);
         }
      }

      function syncDynamicFields() {
         const isRented = $(form).find('#ownershipType').val() === 'rented';
         $(form).find('.rented-only-field').toggleClass('d-none', !isRented);

         const unit = $(form).find('#meterType').val() === 'hrs' ? 'HRS' : 'KM';
         $(form).find('.vh-unit-label').text(unit);
      }

      function syncFilterIndicator() {
         let activeCount = 0;

         filterSelectors.forEach(function(selector) {
            const val = $(selector).val();
            if (val !== null && String(val).trim() !== '') {
               activeCount++;
               $(selector).addClass('border-primary');
            } else {
               $(selector).removeClass('border-primary');
            }
         });

         const $btn = $('#customFilterToggleBtn');
         const $badge = $('#filterActiveCount');
         const $resetBtn = $('#resetVehicleFiltersBtn');

         if (activeCount > 0) {
            $btn.addClass('has-active-filters is-filtered').attr('title', `Filter Vehicles (${activeCount} active)`);
            $badge.text(activeCount);
            $resetBtn.removeClass('d-none');
         } else {
            $btn.removeClass('has-active-filters is-filtered').attr('title', 'Filter Vehicles');
            $badge.text('0');
            $resetBtn.addClass('d-none');
         }
      }

      function buildPdfExportUrl() {
         const params = new URLSearchParams({
            ownership_type: $('#filterOwnership').val() || '',
            meter_type: $('#filterMeterType').val() || '',
            status: $('#filterStatus').val() || ''
         });
         return "{{ route('vh.vehicles.export.pdf') }}?" + params.toString();
      }

      $('#customFilterToggleBtn').on('click', function(e) {
         e.stopPropagation();
         const $menu = $('#customFilterMenu');
         const isOpen = $menu.toggleClass('show').hasClass('show');
         $(this).attr('aria-expanded', isOpen ? 'true' : 'false');
      });

      $('#customFilterMenu').on('click', function(e) {
         e.stopPropagation();
      });

      $(document).on('click', function(e) {
         if (!$(e.target).closest('.card-edge-filter-wrap').length) {
            $('#customFilterMenu').removeClass('show');
            $('#customFilterToggleBtn').attr('aria-expanded', 'false');
         }
      });

      $(form).find('#ownershipType, #meterType').on('change', syncDynamicFields);

      $(form).find('input, select').on('input change', function() {
         $(this).removeClass('is-invalid');
         const nameAttr = $(this).attr('name');
         if (nameAttr) {
            $('#' + nameAttr + '_error').html('');
         }
      });

      const table = $('#vehiclesTable').DataTable({
         processing: true,
         serverSide: true,
         ajax: {
            url: "{{ route('vh.vehicles.datatable') }}",
            data: function(d) {
               d.ownership_type = $('#filterOwnership').val();
               d.meter_type = $('#filterMeterType').val();
               d.status = $('#filterStatus').val();
            }
         },
         dom: 'Bfrtip',
         buttons: [{
            extend: 'excel',
            text: 'Excel',
            className: 'buttons-excel dt-button',
            exportOptions: {
               columns: [0, 1, 2, 3, 4, 5, 6],
               format: {
                  body: function(data, row, column) {
                     if (column === 6) {
                        return /checked/i.test(data || '') ? 'Active' : 'Inactive';
                     }
                     return data ? String(data).replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                  }
               }
            }
         }],
         columns: [{
               data: 'DT_RowIndex',
               name: 'DT_RowIndex',
               orderable: false,
               searchable: false
            },
            {
               data: 'vehicle_info',
               name: 'vehicle_info'
            },
            {
               data: 'ownership_badge',
               name: 'vh_vehicles.ownership_type'
            },
            {
               data: 'meter_info',
               name: 'vh_vehicles.current_meter'
            },
            {
               data: 'assignment_info',
               name: 'p.project_name'
            },
            {
               data: 'expiry_info',
               name: 'vh_vehicles.insurance_expiry',
               orderable: false
            },
            {
               data: 'status_badge',
               name: 'vh_vehicles.status',
               className: 'text-center'
            },
            {
               data: 'action',
               name: 'action',
               className: 'text-center',
               orderable: false,
               searchable: false
            }
         ],
         order: [
            [1, 'asc']
         ]
      });

      let searchTimer;
      $('#customTableSearch').on('keyup input', function() {
         const val = $(this).val();
         clearTimeout(searchTimer);
         searchTimer = setTimeout(function() {
            table.search(val).draw();
         }, 250);
      });

      $('#customExcelBtn').on('click', function() {
         table.button('.buttons-excel').trigger();
      });

      $('#customPdfBtn').on('click', function() {
         window.location.href = buildPdfExportUrl();
      });

      $('#filterOwnership, #filterMeterType, #filterStatus').on('change', function() {
         syncFilterIndicator();
         table.ajax.reload();
      });

      $('#resetVehicleFiltersBtn').on('click', function(e) {
         e.stopPropagation();
         $('#filterOwnership, #filterMeterType, #filterStatus').val('');
         syncFilterIndicator();
         table.ajax.reload();
      });

      syncFilterIndicator();

      $('#openAddVehicleModalBtn').on('click', function() {
         form.reset();
         clearFormState();
         $('#vehicleId').val('');
         $('#vehicleModalLabel').text('Add Vehicle');
         $('#ownershipType').val('owned');
         $('#meterType').val('km');
         $('#openingMeter').val('');
         $('#currentMeter').val('');
         $('#vehicleStatus').val('1');
         syncDynamicFields();
         modal.show();
      });

      $(document).on('click', '.editVehicleBtn', function() {
         const raw = $(this).attr('data-vehicle');
         if (!raw) return;
         let data = null;
         try {
            data = JSON.parse(raw);
         } catch (err) {
            return;
         }
         if (!data) return;

         form.reset();
         clearFormState();
         $('#vehicleId').val(data.id || '');
         $('#vehicleModalLabel').text('Edit Vehicle');
         $('#vehicleNumber').val(data.vehicle_number || '');
         $('#vehicleType').val(data.vehicle_type || '');
         $('#makeModel').val(data.make_model || '');
         $('#ownershipType').val(data.ownership_type || 'owned');
         $('#vendorName').val(data.vendor_name || '');
         $('#rentAmount').val(data.rent_amount !== null && data.rent_amount !== undefined ? data.rent_amount : '');
         $('#rentCycle').val(data.rent_cycle || '');
         $('#meterType').val(data.meter_type || 'km');
         $('#openingMeter').val(formatMeterInputValue(data.opening_meter));
         $('#currentMeter').val(formatMeterInputValue(data.current_meter));
         $('#projectId').val(data.project_id || '');
         $('#assignedDriverId').val(data.assigned_driver_id || '');
         $('#rcNumber').val(data.rc_number || '');
         $('#insuranceExpiry').val(data.insurance_expiry || '');
         $('#fitnessExpiry').val(data.fitness_expiry || '');
         $('#pucExpiry').val(data.puc_expiry || '');
         $('#vehicleStatus').val(data.status ?? 1);
         $('#vehicleNotes').val(data.notes || '');

         syncDynamicFields();
         modal.show();
      });

      $(form).on('submit', function(e) {
         e.preventDefault();
         if (typeof formValidation !== 'undefined' && typeof formValidation.validate === 'function') {
            if (!formValidation.validate(form)) return;
         }

         const id = $('#vehicleId').val();
         const url = id ?
            "{{ url('vh/vehicles') }}/" + encodeURIComponent(id) :
            "{{ route('vh.vehicles.store') }}";
         const method = id ? 'PUT' : 'POST';
         const btn = $('#saveVehicleBtn');
         const originalText = btn.text();

         btn.prop('disabled', true).text('Saving...');
         $(form).find('.error').html('');
         $(form).find('.form-control, .form-select').removeClass('is-invalid');

         $.ajax({
            url: url,
            method: method,
            data: $(form).serialize(),
            headers: {
               'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
               btn.prop('disabled', false).text(originalText);
               modal.hide();
               table.ajax.reload(null, false);
               if (typeof window.showAlert === 'function') {
                  window.showAlert(res.status || 'success', res.message || 'Saved successfully.');
               }
            },
            error: function(xhr) {
               btn.prop('disabled', false).text(originalText);
               if (typeof formValidation !== 'undefined' && typeof formValidation.requestError === 'function') {
                  formValidation.requestError(form, xhr, 'Validation failed. Please check inputs.');
               } else if (typeof window.showAlert === 'function') {
                  window.showAlert('error', xhr.responseJSON?.message || 'Validation failed. Please check inputs.');
               }
            }
         });
      });

      $(document).on('change', '.vehicle-status-toggle', function() {
         const toggle = $(this);
         const id = toggle.data('id');
         const nextChecked = toggle.is(':checked');

         $.ajax({
            url: "{{ url('vh/vehicles') }}/" + encodeURIComponent(id) + "/toggle-status",
            method: 'PATCH',
            headers: {
               'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
               table.ajax.reload(null, false);
               if (typeof window.showAlert === 'function') {
                  window.showAlert(res.status || 'success', res.message || 'Status updated.');
               }
            },
            error: function(xhr) {
               toggle.prop('checked', !nextChecked);
               if (typeof window.showAlert === 'function') {
                  window.showAlert('error', xhr.responseJSON?.message || 'Failed to update status.');
               }
            }
         });
      });

      $(document).on('click', '.deleteVehicleBtn', function() {
         $('#deleteVehicleId').val($(this).data('id'));
         deleteModal.show();
      });

      $('#confirmDeleteVehicleBtn').on('click', function() {
         const id = $('#deleteVehicleId').val();
         const btn = $(this);
         btn.prop('disabled', true).text('Deleting...');

         $.ajax({
            url: "{{ url('vh/vehicles') }}/" + encodeURIComponent(id),
            method: 'DELETE',
            headers: {
               'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function(res) {
               btn.prop('disabled', false).text('Yes, Delete');
               deleteModal.hide();
               table.ajax.reload(null, false);
               if (typeof window.showAlert === 'function') {
                  window.showAlert(res.status || 'success', res.message || 'Vehicle deleted.');
               }
            },
            error: function(xhr) {
               btn.prop('disabled', false).text('Yes, Delete');
               if (typeof window.showAlert === 'function') {
                  window.showAlert('error', xhr.responseJSON?.message || 'Failed to delete vehicle.');
               }
            }
         });
      });
   });
</script>
@endsection