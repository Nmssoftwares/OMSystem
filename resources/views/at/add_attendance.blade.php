@extends('at.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-calendar-check text-primary me-2"></i>Mark Daily Attendance</h5>
                    <a href="{{ route('at.attendance.index') }}" class="btn btn-outline-secondary btn-sm px-3" style="border-radius: 6px; font-weight: 600;">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>

                <form id="addAttendanceForm" novalidate>
                    @csrf

                    <!-- Top Controls: Date + Project/Site + Mode Selection -->
                    <div class="row g-3 align-items-end mb-4 pb-3 border-bottom">
                        <div class="col-md-3">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" id="attendance_date" name="attendance_date" value="{{ $maxDate }}" min="{{ $minDate }}" max="{{ $maxDate }}" required>
                                <label class="form-label-joint">Attendance Date*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="attendance_date_error"></small>
                        </div>

                        <div class="col-md-3">
                            <div class="input-floating-wrap">
                                <select class="form-select" id="project_id" name="project_id">
                                    <option value="">General / Unassigned Site</option>
                                    @foreach(($projects ?? collect()) as $project)
                                    <option value="{{ $project->id }}">{{ $project->project_name }}</option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint">Project / Site</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold text-muted d-block mb-1">Entry Mode</label>
                            <div class="btn-group w-100" role="group" aria-label="Attendance Entry Mode">
                                <input type="radio" class="btn-check" name="entry_mode" id="mode_all_workers" value="all" checked>
                                <label class="btn btn-outline-primary btn-sm fw-semibold py-2" for="mode_all_workers">
                                    <i class="bi bi-people-fill me-1"></i> All ({{ $workers->count() }})
                                </label>

                                <input type="radio" class="btn-check" name="entry_mode" id="mode_selected_workers" value="selected">
                                <label class="btn btn-outline-primary btn-sm fw-semibold py-2" for="mode_selected_workers">
                                    <i class="bi bi-person-plus-fill me-1"></i> Selected
                                </label>
                            </div>
                        </div>

                        <!-- Quick Search Box (Visible in All Active Workers mode for fast filtering on 100+ staff) -->
                        <div class="col-md-3" id="allWorkersSearchWrap">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="quickWorkerSearch" placeholder=" ">
                                <label class="form-label-joint">Search Worker Name / Code...</label>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================================= -->
                    <!-- MODE 1: ALL ACTIVE WORKERS (role = 3, status = 1)         -->
                    <!-- ========================================================= -->
                    <div id="allWorkersContainer">
                        @if($workers->isEmpty())
                        <div class="alert alert-warning mb-3">
                            No active employees (role = 3) found in this company.
                        </div>
                        @else
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small">
                                Showing <strong>{{ $workers->count() }}</strong> active worker(s). Default is <strong>Present (Full Day)</strong>.
                            </span>
                            <button type="button" class="btn btn-outline-success btn-sm px-3 fw-semibold" id="setAllPresentBtn" style="border-radius: 6px;">
                                <i class="bi bi-check2-all me-1"></i> Reset All to Present
                            </button>
                        </div>

                        <div class="table-responsive" style="max-height: 540px; overflow-y: auto;">
                            <table class="table table-hover align-middle mb-0" id="allWorkersTable">
                                <thead class="table-light sticky-top" style="z-index: 2;">
                                    <tr>
                                        <th width="5%">#</th>
                                        <th width="32%">Employee / Labour</th>
                                        <th width="28%">Attendance Status*</th>
                                        <th width="10%" class="text-center">Units</th>
                                        <th width="25%">Remarks / OT Note</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($workers as $idx => $worker)
                                    @php
                                    $fullName = trim($worker->first_name . ' ' . $worker->last_name);
                                    $searchKey = strtolower($fullName . ' ' . ($worker->employee_code ?? '') . ' ' . ($worker->designation ?? '') . ' ' . ($worker->phone ?? ''));
                                    @endphp
                                    <tr class="all-worker-row" data-search="{{ $searchKey }}">
                                        <td class="text-muted fw-semibold">{{ $idx + 1 }}</td>
                                        <td>
                                            <input type="hidden" name="entries[{{ $idx }}][user_id]" value="{{ $worker->id }}" class="all-mode-input">
                                            <div class="fw-bold text-dark">
                                                @if($worker->employee_code)
                                                <span class="badge bg-light text-dark border me-1">{{ $worker->employee_code }}</span>
                                                @endif
                                                {{ $fullName }}
                                            </div>
                                            @if($worker->designation || $worker->phone)
                                            <small class="text-muted">
                                                {{ $worker->designation ?? '' }}{{ ($worker->designation && $worker->phone) ? ' • ' : '' }}{{ $worker->phone ?? '' }}
                                            </small>
                                            @endif
                                        </td>
                                        <td>
                                            <select name="entries[{{ $idx }}][attendance_code]" class="form-select form-select-sm status-select all-mode-input" required>
                                                @foreach($statusMeta as $code => $meta)
                                                <option value="{{ $code }}" data-units="{{ number_format($meta['units'], 1) }}" {{ (int)$code === 1 ? 'selected' : '' }}>
                                                    {{ $meta['label'] }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <span class="fw-bold text-dark day-units-badge">1.0</span>
                                        </td>
                                        <td>
                                            <input type="text" class="form-control form-control-sm all-mode-input" name="entries[{{ $idx }}][remarks]" maxlength="255" placeholder="Optional OT / note...">
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @endif
                    </div>

                    <!-- ========================================================= -->
                    <!-- MODE 2: SELECTED WORKERS + ADMIN (role IN [2, 3])         -->
                    <!-- ========================================================= -->
                    <div id="selectedWorkersContainer" style="display: none;">
                        <div id="attendanceRowsContainer">
                            <!-- Initial Row -->
                            <div class="attendance-row row g-3 align-items-center mb-3 pb-3 border-bottom position-relative">
                                <!-- Select Employee / Labour / Admin -->
                                <div class="col-md-4">
                                    <div class="input-floating-wrap">
                                        <select name="entries[0][user_id]" class="form-select worker-select selected-mode-input" disabled required>
                                            <option value="">Choose worker / admin...</option>
                                            @foreach($selectableUsers as $u)
                                            @php
                                            $uName = trim($u->first_name . ' ' . $u->last_name);
                                            $roleTag = (int) $u->role === 2 ? ' [Admin]' : '';
                                            $metaTag = $u->employee_code ? ' (' . $u->employee_code . ')' : ($u->phone ? ' (' . $u->phone . ')' : '');
                                            @endphp
                                            <option value="{{ $u->id }}">{{ $uName }}{{ $roleTag }}{{ $metaTag }}</option>
                                            @endforeach
                                        </select>
                                        <label class="form-label-joint">Worker / Admin*</label>
                                    </div>
                                </div>

                                <!-- Attendance Status (0 to 5) -->
                                <div class="col-md-3">
                                    <div class="input-floating-wrap">
                                        <select name="entries[0][attendance_code]" class="form-select status-select selected-mode-input" disabled required>
                                            @foreach($statusMeta as $code => $meta)
                                            <option value="{{ $code }}" data-units="{{ number_format($meta['units'], 1) }}" {{ (int)$code === 1 ? 'selected' : '' }}>
                                                {{ $meta['label'] }}
                                            </option>
                                            @endforeach
                                        </select>
                                        <label class="form-label-joint">Attendance Status*</label>
                                    </div>
                                </div>

                                <!-- Day Units (Auto Preview) -->
                                <div class="col-md-1">
                                    <div class="input-floating-wrap">
                                        <input type="text" class="form-control text-center fw-bold day-units-preview" value="1.0" readonly tabindex="-1">
                                        <label class="form-label-joint">Units</label>
                                    </div>
                                </div>

                                <!-- Remarks / OT Note -->
                                <div class="col-md-3">
                                    <div class="input-floating-wrap">
                                        <input type="text" class="form-control selected-mode-input" name="entries[0][remarks]" maxlength="255" placeholder=" " disabled>
                                        <label class="form-label-joint">Remarks / OT Note</label>
                                    </div>
                                </div>

                                <!-- Remove Row Button -->
                                <div class="col-md-1 text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:34px; height:34px; display:none; align-items:center; justify-content:center; margin:auto;">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Add More Row Button -->
                        <div class="mb-4 mt-2">
                            <button type="button" class="btn btn-outline-primary btn-sm px-3" id="addRowBtn" style="border-radius: 6px; font-weight: 600;">
                                <i class="bi bi-plus-lg me-1"></i> Add Another User
                            </button>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex justify-content-between align-items-center pt-3 mt-3 border-top">
                        <button type="button" class="btn btn-danger px-4 py-2" id="clearBtn" style="border-radius:6px; font-weight:600; font-size:13px;">CLEAR</button>
                        <button type="submit" class="btn px-5 py-2" id="saveBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">SAVE ALL ENTRIES</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<a href="{{ route('at.attendance.index') }}" title="View Attendance List" class="floating-action-btn">
    <i class="bi bi-eye-fill"></i>
</a>
@endsection

@section('scripts')
<script>
    let rowIndex = 0;
    const workerOptionItems = @json($workerOptionItems);
    const statusOptionItems = @json($statusOptionItems);

    let workerOptions = '<option value="">Choose worker / admin...</option>';
    workerOptionItems.forEach(function(item) {
        workerOptions += `<option value="${item.id}">${$('<div>').text(item.label).html()}</option>`;
    });

    let statusOptions = '';
    statusOptionItems.forEach(function(item) {
        const isSelected = item.selected ? 'selected' : '';
        statusOptions += `<option value="${item.code}" data-units="${item.units}" ${isSelected}>${$('<div>').text(item.label).html()}</option>`;
    });

    function syncWorkerDropdowns() {
        let selectedIds = [];
        $('.worker-select').each(function() {
            let val = $(this).val();
            if (val) {
                selectedIds.push(val);
            }
        });

        $('.worker-select').each(function() {
            let currentSelect = $(this);
            let currentVal = currentSelect.val();

            currentSelect.find('option').each(function() {
                let optVal = $(this).val();
                if (!optVal) return;

                if (selectedIds.includes(optVal) && optVal !== currentVal) {
                    $(this).prop('disabled', true).hide();
                } else {
                    $(this).prop('disabled', false).show();
                }
            });
        });
    }

    function switchEntryMode(mode) {
        $('.is-invalid').removeClass('is-invalid');
        $('.error').html('');

        if (mode === 'all') {
            $('#allWorkersContainer').show();
            $('#allWorkersSearchWrap').show();
            $('#selectedWorkersContainer').hide();

            // Enable all-mode inputs, disable selected-mode inputs so only active mode submits
            $('.all-mode-input').prop('disabled', false);
            $('.selected-mode-input').prop('disabled', true);
        } else {
            $('#allWorkersContainer').hide();
            $('#allWorkersSearchWrap').hide();
            $('#selectedWorkersContainer').show();

            // Enable selected-mode inputs, disable all-mode inputs
            $('.all-mode-input').prop('disabled', true);
            $('.selected-mode-input').prop('disabled', false);
            syncWorkerDropdowns();
        }
    }

    function toggleRemoveButtons() {
        let rowCount = $('.attendance-row').length;
        if (rowCount > 1) {
            $('.removeRowBtn').css('display', 'flex');
        } else {
            $('.removeRowBtn').hide();
        }
    }

    $(document).ready(function() {
        const minDate = "{{ $minDate }}";
        const maxDate = "{{ $maxDate }}";

        // Initialize default mode ('all')
        switchEntryMode('all');

        // Toggle between All Active Workers & Selected Workers
        $('input[name="entry_mode"]').on('change', function() {
            switchEntryMode($(this).val());
        });

        // Quick Search in All Active Workers mode
        $('#quickWorkerSearch').on('keyup input', function() {
            let term = $(this).val().toLowerCase().trim();
            $('#allWorkersTable tbody tr.all-worker-row').each(function() {
                let haystack = $(this).data('search') || '';
                $(this).toggle(haystack.indexOf(term) !== -1);
            });
        });

        // Reset all rows in Mode 1 to Present (1)
        $('#setAllPresentBtn').on('click', function() {
            $('#allWorkersTable tbody tr.all-worker-row').each(function() {
                $(this).find('.status-select').val('1');
                $(this).find('.day-units-badge').text('1.0');
            });
        });

        // Date bounds check (last 30 days up to today)
        $('#attendance_date').on('change', function() {
            let val = $(this).val();
            $('#attendance_date_error').text('');
            $(this).removeClass('is-invalid');

            if (val && (val < minDate || val > maxDate)) {
                $('#attendance_date').addClass('is-invalid');
                $('#attendance_date_error').text('Date must be between ' + minDate + ' and ' + maxDate + '.');
            }
        });

        $(document).on('change', '.worker-select', function() {
            $(this).removeClass('is-invalid');
            syncWorkerDropdowns();
        });

        // Update Day Units preview in both modes when status changes
        $(document).on('change', '.status-select', function() {
            $(this).removeClass('is-invalid');
            let units = $(this).find('option:selected').data('units') || '0.0';

            let $rowDiv = $(this).closest('.attendance-row');
            if ($rowDiv.length) {
                $rowDiv.find('.day-units-preview').val(units);
            }

            let $tr = $(this).closest('tr');
            if ($tr.length) {
                $tr.find('.day-units-badge').text(units);
            }
        });

        // Add New Row (Mode 2: Selected Workers + Admin)
        $('#addRowBtn').on('click', function() {
            rowIndex++;
            let newRow = `
                <div class="attendance-row row g-3 align-items-center mb-3 pb-3 border-bottom position-relative">
                    <div class="col-md-4">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][user_id]" class="form-select worker-select selected-mode-input" required>
                                ${workerOptions}
                            </select>
                            <label class="form-label-joint">Worker / Admin*</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <select name="entries[${rowIndex}][attendance_code]" class="form-select status-select selected-mode-input" required>
                                ${statusOptions}
                            </select>
                            <label class="form-label-joint">Attendance Status*</label>
                        </div>
                    </div>
                    <div class="col-md-1">
                        <div class="input-floating-wrap">
                            <input type="text" class="form-control text-center fw-bold day-units-preview" value="1.0" readonly tabindex="-1">
                            <label class="form-label-joint">Units</label>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <input type="text" class="form-control selected-mode-input" name="entries[${rowIndex}][remarks]" maxlength="255" placeholder=" ">
                            <label class="form-label-joint">Remarks / OT Note</label>
                        </div>
                    </div>
                    <div class="col-md-1 text-center">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle removeRowBtn" title="Remove" style="width:34px; height:34px; display:flex; align-items:center; justify-content:center; margin:auto;">
                            <i class="bi bi-trash"></i>
                        </button>
                    </div>
                </div>`;

            $('#attendanceRowsContainer').append(newRow);
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });

        // Remove Row (Mode 2)
        $(document).on('click', '.removeRowBtn', function() {
            $(this).closest('.attendance-row').remove();
            toggleRemoveButtons();
            syncWorkerDropdowns();
        });

        // Submit Form (Works seamlessly for both Mode 1 and Mode 2)
        $('#addAttendanceForm').on('submit', function(e) {
            e.preventDefault();
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            let isValid = true;
            let selectedDate = $('#attendance_date').val();
            let activeMode = $('input[name="entry_mode"]:checked').val();

            if (!selectedDate) {
                $('#attendance_date_error').text('Attendance date is required.');
                $('#attendance_date').addClass('is-invalid');
                isValid = false;
            } else if (selectedDate < minDate || selectedDate > maxDate) {
                $('#attendance_date_error').text('Only dates from the last 30 days up to today are allowed.');
                $('#attendance_date').addClass('is-invalid');
                isValid = false;
            }

            if (activeMode === 'all') {
                if ($('#allWorkersTable tbody tr.all-worker-row').length === 0) {
                    isValid = false;
                }
            } else {
                $('.attendance-row').each(function() {
                    let worker = $(this).find('.worker-select').val();
                    let status = $(this).find('.status-select').val();

                    if (!worker) {
                        $(this).find('.worker-select').addClass('is-invalid');
                        isValid = false;
                    }
                    if (status === '' || status === null) {
                        $(this).find('.status-select').addClass('is-invalid');
                        isValid = false;
                    }
                });
            }

            if (!isValid) {
                if (typeof showAlert === 'function') {
                    showAlert('danger', 'Please fill out all required fields properly.');
                }
                return false;
            }

            const btn = $('#saveBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>SAVING ALL...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('at.attendance.store') }}",
                type: "POST",
                data: $(this).serialize(),
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        } else {
                            alert(response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('at.attendance.index') }}?date=" + encodeURIComponent(selectedDate);
                        }, 1000);
                    } else {
                        btn.prop('disabled', false).text('SAVE ALL ENTRIES');
                        if (typeof showAlert === 'function') {
                            showAlert('danger', response.message || 'Something went wrong.');
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('SAVE ALL ENTRIES');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }

                    if (xhr.status === 422 && xhr.responseJSON?.errors?.project_id) {
                        $('#project_id').addClass('is-invalid');
                        $('#project_id_error').text(xhr.responseJSON.errors.project_id[0]);
                    }

                    let errorMsg = xhr.responseJSON?.message || 'Error saving attendance.';
                    if (typeof showAlert === 'function') {
                        showAlert('danger', errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                }
            });
        });

        // Clear Form
        $('#clearBtn').on('click', function() {
            $('#addAttendanceForm')[0].reset();
            $('#attendance_date').val(maxDate);
            $('#project_id').val('');
            $('#mode_all_workers').prop('checked', true);
            $('#quickWorkerSearch').val('');
            $('#allWorkersTable tbody tr.all-worker-row').show();
            $('#allWorkersTable tbody .day-units-badge').text('1.0');

            $('.attendance-row:not(:first)').remove();
            $('.day-units-preview').val('1.0');
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');
            toggleRemoveButtons();
            switchEntryMode('all');
        });
    });
</script>
@endsection