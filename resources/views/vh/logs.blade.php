@extends('shared.layouts.app')

@section('styles')
<style>
    #logsTable_wrapper .dt-buttons,
    #logsTable_wrapper .dataTables_filter {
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
@php
$totalLogs = (int) ($summary->total_logs ?? 0);
$totalRun = (float) ($summary->total_run ?? 0);
$totalLiters = (float) ($summary->total_liters ?? 0);
$totalFuelAmount = (float) ($summary->total_fuel_amount ?? 0);
@endphp

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <!-- Unified Top Header -->
            <header class="view-page-header shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h1 class="view-page-title mb-0">
                    <i class="bi bi-speedometer2 text-primary me-1" aria-hidden="true"></i>Running &amp; Fuel Logs
                </h1>
                <div class="d-flex flex-wrap align-items-center gap-2" id="viewPageActions">
                    <div class="view-page-tools d-flex flex-nowrap align-items-center gap-2">
                        <div class="view-page-search">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="text" class="form-control" id="customTableSearch" placeholder="Search vehicle, site, remarks..." aria-label="Search running and fuel logs">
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
                            <button class="card-edge-filter-btn" type="button" id="customFilterToggleBtn" title="Filter Logs" aria-label="Filter Logs">
                                <i class="bi bi-funnel-fill fs-5" aria-hidden="true"></i>
                                <span class="filter-active-badge" id="filterActiveCount">0</span>
                            </button>
                            <div class="custom-edge-dropdown shadow-lg" id="customFilterMenu" style="min-width: 280px;">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                    <span class="small fw-bold text-dark">Filter Logs</span>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-danger text-decoration-none d-none" id="resetLogFiltersBtn" style="font-size: 0.75rem;">
                                        <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>Reset
                                    </button>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterVehicleId">Vehicle</label>
                                    <select class="form-select form-select-sm" id="filterVehicleId">
                                        <option value="">All Vehicles</option>
                                        @foreach($vehicles ?? [] as $veh)
                                        <option value="{{ $veh->id }}">{{ $veh->vehicle_number }} ({{ $veh->vehicle_type }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterProjectId">Project Site</label>
                                    <select class="form-select form-select-sm" id="filterProjectId">
                                        <option value="">All Sites</option>
                                        @foreach($projects ?? [] as $proj)
                                        <option value="{{ $proj->id }}">{{ $proj->project_name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="form-label small fw-semibold text-muted mb-1" for="filterMonth">Month</label>
                                    <input type="month" class="form-control form-control-sm" id="filterMonth" value="{{ now()->format('Y-m') }}" max="{{ now()->format('Y-m') }}" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}">
                                </div>
                            </div>
                        </div>
                    </div>

                    <button type="button" title="Add Log" class="btn view-page-action" id="openAddLogModalBtn">
                        <i class="bi bi-plus-circle-fill me-1" aria-hidden="true"></i>Add Log
                    </button>
                </div>
            </header>

            <!-- Logs Table -->
            <div class="card-soft datatable-card shadow-sm position-relative" data-table-toolbar="custom">
                <div class="table-responsive">
                    <table id="logsTable" class="table table-hover align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Vehicle</th>
                                <th>Meter Reading &amp; Run</th>
                                <th>Fuel</th>
                                <th>Site &amp; Driver</th>
                                <th class="text-center" style="width: 105px;">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Add / Edit Log Modal -->
<div class="modal fade" id="logModal" tabindex="-1" aria-labelledby="logModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <form id="logForm" novalidate>
                @csrf
                <input type="hidden" id="logId" name="log_id">
                <div class="modal-header bg-light border-bottom py-3">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded bg-primary-subtle text-primary p-2 d-flex align-items-center justify-content-center">
                            <i class="bi bi-fuel-pump-fill fs-5" aria-hidden="true"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0" id="logModalLabel">Add Running &amp; Fuel Log</h5>
                            <small class="text-muted">Record start/end meter reading and fuel consumption.</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="logVehicleId" class="form-label small fw-semibold">Vehicle <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="logVehicleId" name="vehicle_id" required>
                                <option value="">Select Vehicle</option>
                                @foreach($vehicles ?? [] as $veh)
                                @php $u = $veh->meter_type === \App\Models\VhVehicle::METER_HRS ? 'HRS' : 'KM'; @endphp
                                <option value="{{ $veh->id }}"
                                    data-meter-type="{{ $veh->meter_type }}"
                                    data-current-meter="{{ $veh->current_meter }}"
                                    data-project-id="{{ $veh->project_id ?? '' }}"
                                    data-driver-id="{{ $veh->assigned_driver_id ?? '' }}">
                                    {{ $veh->vehicle_number }} - {{ $veh->vehicle_type }} ({{ number_format((float) $veh->current_meter, 1) }} {{ $u }})
                                </option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="vehicle_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="logDate" class="form-label small fw-semibold">Log Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="logDate" name="log_date" value="{{ now()->format('Y-m-d') }}" onkeydown="return false" onpaste="return false" autocomplete="off" onclick="try{this.showPicker?.()}catch(e){}" required>
                            <small class="text-danger error mt-1 d-block" id="log_date_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="logProjectId" class="form-label small fw-semibold">Project Site</label>
                            <select class="form-select form-select-sm" id="logProjectId" name="project_id">
                                <option value="">Unassigned</option>
                                @foreach($projects ?? [] as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->project_name }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                        </div>

                        <div class="col-md-6">
                            <label for="logDriverId" class="form-label small fw-semibold">Driver / Operator</label>
                            <select class="form-select form-select-sm" id="logDriverId" name="driver_id">
                                <option value="">Unassigned</option>
                                @foreach($drivers ?? [] as $drv)
                                @php $dName = trim(($drv->first_name ?? '') . ' ' . ($drv->last_name ?? '')); @endphp
                                <option value="{{ $drv->id }}">{{ $drv->employee_code ? '[' . $drv->employee_code . '] ' : '' }}{{ $dName }}</option>
                                @endforeach
                            </select>
                            <small class="text-danger error mt-1 d-block" id="driver_id_error"></small>
                        </div>

                        <!-- Meter Readings -->
                        <div class="col-md-4">
                            <label for="startMeter" class="form-label small fw-semibold">Start Meter (<span class="vh-log-unit">KM</span>) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="startMeter" name="start_meter" value="0" required>
                            <small class="text-danger error mt-1 d-block" id="start_meter_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label for="endMeter" class="form-label small fw-semibold">End Meter (<span class="vh-log-unit">KM</span>) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="endMeter" name="end_meter" value="0" required>
                            <small class="text-danger error mt-1 d-block" id="end_meter_error"></small>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Calculated Run (<span class="vh-log-unit">KM</span>)</label>
                            <input type="text" class="form-control form-control-sm bg-light fw-bold" id="calculatedRunDisplay" value="0.00" readonly>
                        </div>

                        <!-- Fuel Fields -->
                        <div class="col-md-3">
                            <label for="fuelType" class="form-label small fw-semibold">Fuel Type</label>
                            <input type="text" class="form-control form-control-sm" id="fuelType" name="fuel_type" list="vhFuelSuggestions" placeholder="Diesel, Petrol...">
                            <datalist id="vhFuelSuggestions">
                                <option value="Diesel">
                                <option value="Petrol">
                                <option value="CNG">
                                <option value="EV Charge">
                            </datalist>
                            <small class="text-danger error mt-1 d-block" id="fuel_type_error"></small>
                        </div>

                        <div class="col-md-3">
                            <label for="fuelLiters" class="form-label small fw-semibold">Fuel Qty (L)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="fuelLiters" name="fuel_liters" placeholder="0.00">
                            <small class="text-danger error mt-1 d-block" id="fuel_liters_error"></small>
                        </div>

                        <div class="col-md-3">
                            <label for="fuelRate" class="form-label small fw-semibold">Rate (&#8377;/L)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="fuelRate" name="fuel_rate" placeholder="0.00">
                            <small class="text-danger error mt-1 d-block" id="fuel_rate_error"></small>
                        </div>

                        <div class="col-md-3">
                            <label for="fuelAmount" class="form-label small fw-semibold">Fuel Amount (&#8377;)</label>
                            <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="fuelAmount" name="fuel_amount" placeholder="0.00">
                            <small class="text-danger error mt-1 d-block" id="fuel_amount_error"></small>
                        </div>

                        <div class="col-12">
                            <label for="logRemarks" class="form-label small fw-semibold">Remarks</label>
                            <input type="text" class="form-control form-control-sm" id="logRemarks" name="remarks" placeholder="Optional trip / shift notes">
                            <small class="text-danger error mt-1 d-block" id="remarks_error"></small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3" id="saveLogBtn">Save Log</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteLogModal" tabindex="-1" aria-labelledby="deleteLogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded bg-danger-subtle text-danger p-2 d-flex align-items-center justify-content-center">
                        <i class="bi bi-trash3 fs-5" aria-hidden="true"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deleteLogModalLabel">Delete Log Entry?</h5>
                        <small class="text-muted">This action cannot be undone.</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                <p class="text-muted mb-0">This running &amp; fuel log entry will be deleted permanently.</p>
                <input type="hidden" id="deleteLogId">
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteLogBtn">Yes, Delete</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const modalEl = document.getElementById('logModal');
        const modal = new bootstrap.Modal(modalEl);
        const deleteModalEl = document.getElementById('deleteLogModal');
        const deleteModal = new bootstrap.Modal(deleteModalEl);
        const form = document.getElementById('logForm');

        function normalizeMeterDefault(val) {
            if (val === null || val === undefined || String(val).trim() === '') {
                return '0';
            }
            const num = Number(val);
            return Number.isNaN(num) ? '0' : String(num);
        }

        function clearFormState() {
            $(form).find('.error').html('');
            $(form).find('.form-control, .form-select').removeClass('is-invalid');
            if (typeof formValidation !== 'undefined' && typeof formValidation.clear === 'function') {
                formValidation.clear(form);
            }
        }

        function recalcRunAndFuel(autoAmount) {
            const start = parseFloat($('#startMeter').val()) || 0;
            const end = parseFloat($('#endMeter').val()) || 0;
            const diff = Math.max(0, end - start);
            $('#calculatedRunDisplay').val(diff.toFixed(2));

            if (autoAmount) {
                const liters = parseFloat($('#fuelLiters').val());
                const rate = parseFloat($('#fuelRate').val());
                if (!isNaN(liters) && !isNaN(rate) && liters >= 0 && rate >= 0) {
                    $('#fuelAmount').val((liters * rate).toFixed(2));
                }
            }
        }

        function syncVehicleDefaults(isCreate) {
            const $opt = $('#logVehicleId').find('option:selected');
            const meterType = $opt.data('meter-type') || 'km';
            const unit = meterType === 'hrs' ? 'HRS' : 'KM';
            $('.vh-log-unit').text(unit);

            if (isCreate && $opt.val()) {
                const curr = normalizeMeterDefault($opt.data('current-meter'));
                $('#startMeter').val(curr);
                $('#endMeter').val(curr);

                const projId = $opt.data('project-id');
                const drvId = $opt.data('driver-id');
                if (projId && !$('#logProjectId').val()) {
                    $('#logProjectId').val(projId);
                }
                if (drvId && !$('#logDriverId').val()) {
                    $('#logDriverId').val(drvId);
                }
            }
            recalcRunAndFuel(false);
        }

        function syncFilterIndicator() {
            const selectors = ['#filterVehicleId', '#filterProjectId', '#filterMonth'];
            let activeCount = 0;

            selectors.forEach(function(selector) {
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
            const $resetBtn = $('#resetLogFiltersBtn');

            if (activeCount > 0) {
                $btn.addClass('has-active-filters is-filtered').attr('title', `Filter Logs (${activeCount} active)`);
                $badge.text(activeCount);
                $resetBtn.removeClass('d-none');
            } else {
                $btn.removeClass('has-active-filters is-filtered').attr('title', 'Filter Logs');
                $badge.text('0');
                $resetBtn.addClass('d-none');
            }
        }

        function buildPdfExportUrl() {
            const params = new URLSearchParams({
                vehicle_id: $('#filterVehicleId').val() || '',
                project_id: $('#filterProjectId').val() || '',
                month: $('#filterMonth').val() || ''
            });
            return "{{ route('vh.logs.export.pdf') }}?" + params.toString();
        }

        $('#customFilterToggleBtn').on('click', function(e) {
            e.stopPropagation();
            $('#customFilterMenu').toggleClass('show');
        });

        $('#customFilterMenu').on('click', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', function() {
            $('#customFilterMenu').removeClass('show');
        });

        $('#logVehicleId').on('change', function() {
            syncVehicleDefaults(!$('#logId').val());
        });

        $('#startMeter, #endMeter').on('input change blur', function() {
            if (String($(this).val() ?? '').trim() === '') {
                $(this).val('0');
            }
            recalcRunAndFuel(false);
        });

        $('#fuelLiters, #fuelRate').on('input change', function() {
            recalcRunAndFuel(true);
        });

        $(form).find('input, select').on('input change', function() {
            $(this).removeClass('is-invalid');
            const nameAttr = $(this).attr('name');
            if (nameAttr) {
                $('#' + nameAttr + '_error').html('');
            }
        });

        const table = $('#logsTable').DataTable({
            processing: true,
            serverSide: true,
            order: [
                [0, 'desc']
            ],
            ajax: {
                url: "{{ route('vh.logs.datatable') }}",
                data: function(d) {
                    d.vehicle_id = $('#filterVehicleId').val();
                    d.project_id = $('#filterProjectId').val();
                    d.month = $('#filterMonth').val();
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
                        body: function(data) {
                            return data ? String(data).replace(/<[^>]*>?/gm, ' ').replace(/\s+/g, ' ').trim() : '';
                        }
                    }
                }
            }],
            columns: [{
                    data: 'date_formatted',
                    name: 'vh_logs.log_date'
                },
                {
                    data: 'vehicle_col',
                    name: 'vehicle_col'
                },
                {
                    data: 'meter_col',
                    name: 'vh_logs.meter_run'
                },
                {
                    data: 'fuel_col',
                    name: 'vh_logs.fuel_amount'
                },
                {
                    data: 'site_driver_col',
                    name: 'p.project_name'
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

        $('#filterVehicleId, #filterProjectId, #filterMonth').on('change', function() {
            syncFilterIndicator();
            table.ajax.reload();
        });

        $('#resetLogFiltersBtn').on('click', function(e) {
            e.stopPropagation();
            $('#filterVehicleId, #filterProjectId, #filterMonth').val('');
            syncFilterIndicator();
            table.ajax.reload();
        });

        syncFilterIndicator();

        $('#openAddLogModalBtn').on('click', function() {
            form.reset();
            clearFormState();
            $('#logId').val('');
            $('#logModalLabel').text('Add Running & Fuel Log');
            $('#logDate').val("{{ now()->format('Y-m-d') }}");
            $('#startMeter').val('0');
            $('#endMeter').val('0');
            $('#calculatedRunDisplay').val('0.00');
            syncVehicleDefaults(true);
            modal.show();
        });

        $(document).on('click', '.editLogBtn', function() {
            const raw = $(this).attr('data-log');
            if (!raw) return;
            const data = JSON.parse(raw);

            form.reset();
            clearFormState();
            $('#logId').val(data.id || '');
            $('#logModalLabel').text('Edit Running & Fuel Log');
            $('#logVehicleId').val(data.vehicle_id || '');
            $('#logDate').val(data.log_date || '');
            $('#logProjectId').val(data.project_id || '');
            $('#logDriverId').val(data.driver_id || '');
            $('#startMeter').val(normalizeMeterDefault(data.start_meter));
            $('#endMeter').val(normalizeMeterDefault(data.end_meter));
            $('#fuelType').val(data.fuel_type || '');
            $('#fuelLiters').val(data.fuel_liters ?? '');
            $('#fuelRate').val(data.fuel_rate ?? '');
            $('#fuelAmount').val(data.fuel_amount ?? '');
            $('#logRemarks').val(data.remarks || '');

            syncVehicleDefaults(false);
            modal.show();
        });

        $(form).on('submit', function(e) {
            e.preventDefault();
            if (String($('#startMeter').val() ?? '').trim() === '') {
                $('#startMeter').val('0');
            }
            if (String($('#endMeter').val() ?? '').trim() === '') {
                $('#endMeter').val('0');
            }

            if (typeof formValidation !== 'undefined' && typeof formValidation.validate === 'function') {
                if (!formValidation.validate(form)) return;
            }

            const id = $('#logId').val();
            const url = id ?
                "{{ url('vh/logs') }}/" + encodeURIComponent(id) :
                "{{ route('vh.logs.store') }}";
            const method = id ? 'PUT' : 'POST';
            const btn = $('#saveLogBtn');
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
                        window.showAlert(res.status || 'success', res.message || 'Log saved.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text(originalText);
                    if (typeof formValidation !== 'undefined' && typeof formValidation.requestError === 'function') {
                        formValidation.requestError(form, xhr, 'Validation failed. Please check inputs.');
                    } else if (typeof window.showAlert === 'function') {
                        window.showAlert('error', xhr.responseJSON?.message || 'Validation failed.');
                    }
                }
            });
        });

        $(document).on('click', '.deleteLogBtn', function() {
            $('#deleteLogId').val($(this).data('id'));
            deleteModal.show();
        });

        $('#confirmDeleteLogBtn').on('click', function() {
            const id = $('#deleteLogId').val();
            const btn = $(this);
            btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: "{{ url('vh/logs') }}/" + encodeURIComponent(id),
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(res) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    deleteModal.hide();
                    table.ajax.reload(null, false);
                    if (typeof window.showAlert === 'function') {
                        window.showAlert(res.status || 'success', res.message || 'Log deleted.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('Yes, Delete');
                    if (typeof window.showAlert === 'function') {
                        window.showAlert('error', xhr.responseJSON?.message || 'Failed to delete log.');
                    }
                }
            });
        });
    });
</script>
@endsection