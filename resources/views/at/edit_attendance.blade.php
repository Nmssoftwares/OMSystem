@extends('at.layouts.app')

@section('content')
<style>
    .at-edit-card {
        border-radius: 16px;
        border: 1px solid rgba(15, 23, 42, 0.06);
    }
    .at-edit-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
    }
    .at-pill-group {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .at-status-btn {
        border-radius: 10px;
        font-size: 0.85rem;
        font-weight: 700;
        padding: 8px 14px;
        border: 1.5px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        transition: all 0.15s ease;
        cursor: pointer;
        line-height: 1.2;
    }
    .at-status-btn:hover {
        border-color: #94a3b8;
        background: #f1f5f9;
    }
    .at-status-btn.active[data-tone="success"] {
        background: #198754;
        border-color: #198754;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(25, 135, 84, 0.25);
    }
    .at-status-btn.active[data-tone="danger"] {
        background: #dc3545;
        border-color: #dc3545;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(220, 53, 69, 0.25);
    }
    .at-status-btn.active[data-tone="warning"] {
        background: #f59e0b;
        border-color: #f59e0b;
        color: #111827;
        box-shadow: 0 2px 6px rgba(245, 158, 11, 0.25);
    }
    .at-status-btn.active[data-tone="info"] {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(13, 110, 253, 0.25);
    }
</style>

<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card at-edit-card p-4 bg-white shadow-sm position-relative">
                @php
                    $recordDate = optional($attendance->attendance_date)->toDateString() ?? $maxDate;
                    $currentCode = (int) $attendance->attendance_code;
                    $currentUnits = number_format((float) $attendance->day_units, 1);
                    $selectedProjectId = $attendance->project_id;
                    $workerName = trim(($attendance->user->first_name ?? '') . ' ' . ($attendance->user->last_name ?? ''));
                @endphp

                <!-- Header -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h4 class="fw-bold text-dark mb-1">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Attendance
                        </h4>
                        <p class="text-muted small mb-0">
                            @if($workerName)
                                Updating attendance for <strong class="text-dark">{{ $workerName }}</strong>
                                @if(!empty($attendance->user->employee_code))
                                    <span class="badge bg-light text-secondary border ms-1">{{ $attendance->user->employee_code }}</span>
                                @endif
                            @else
                                Change the status, site, or note and click Save Changes.
                            @endif
                        </p>
                    </div>
                    <a href="{{ route('at.attendance.index', ['date' => $recordDate]) }}" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold" style="border-radius: 8px;">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>

                <form id="editAttendanceForm" novalidate>
                    @csrf
                    @method('PUT')

                    <!-- Date & Site Row -->
                    <div class="at-edit-box mb-4">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="edit_attendance_date" class="form-label small fw-bold text-secondary mb-1">
                                    <i class="bi bi-calendar-event me-1"></i>Date
                                </label>
                                <input
                                    type="date"
                                    class="form-control bg-white no-type-date"
                                    id="edit_attendance_date"
                                    value="{{ $recordDate }}"
                                    min="{{ $minDate }}"
                                    max="{{ $maxDate }}"
                                    readonly>
                            </div>

                            <div class="col-md-5">
                                <label for="project_id" class="form-label small fw-bold text-secondary mb-1">
                                    <i class="bi bi-geo-alt me-1"></i>Site / Project
                                </label>
                                <select name="project_id" id="project_id" class="form-select bg-white">
                                    <option value="">General Site (All)</option>
                                    @foreach(($projects ?? collect()) as $project)
                                        <option value="{{ $project->id }}" {{ (string) $selectedProjectId === (string) $project->id ? 'selected' : '' }}>
                                            {{ $project->project_name }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                            </div>

                            <div class="col-md-3">
                                <label for="day_units_display" class="form-label small fw-bold text-secondary mb-1">
                                    <i class="bi bi-clock me-1"></i>Work Days
                                </label>
                                <input
                                    type="text"
                                    class="form-control text-center fw-bold bg-white"
                                    id="day_units_display"
                                    value="{{ $currentUnits }}"
                                    readonly
                                    tabindex="-1">
                            </div>
                        </div>
                    </div>

                    <!-- 1-Click Status Picker -->
                    <div class="mb-4">
                        <label class="form-label small fw-bold text-secondary mb-2 d-block">
                            Attendance Status <span class="text-danger">*</span> <span class="fw-normal text-muted">(Tap to select)</span>
                        </label>

                        <!-- Hidden Select (keeps exact form submission & JS compatibility) -->
                        <select name="attendance_code" id="attendance_code" class="form-select d-none" required>
                            @foreach($statusMeta as $code => $meta)
                                <option
                                    value="{{ $code }}"
                                    data-units="{{ number_format((float) $meta['units'], 1) }}"
                                    {{ $currentCode === (int) $code ? 'selected' : '' }}>
                                    {{ $meta['label'] }}
                                </option>
                            @endforeach
                        </select>

                        <div class="at-pill-group">
                            @foreach($statusMeta as $code => $meta)
                                @php
                                    $codeInt = (int) $code;
                                    $shortText = match($codeInt) {
                                        1 => 'P — Present (1.0)',
                                        2 => 'HD — Half Day (0.5)',
                                        0 => 'A — Absent (0.0)',
                                        3 => '1.5x — Overtime',
                                        4 => '2.0x — Night OT',
                                        5 => '2.5x — Extended OT',
                                        default => $meta['label'],
                                    };
                                    $tone = match($codeInt) {
                                        1 => 'success',
                                        2 => 'warning',
                                        0 => 'danger',
                                        default => 'info',
                                    };
                                @endphp
                                <button type="button"
                                    class="at-status-btn {{ $currentCode === $codeInt ? 'active' : '' }}"
                                    data-code="{{ $code }}"
                                    data-tone="{{ $tone }}"
                                    title="{{ $meta['label'] }}">
                                    {{ $shortText }}
                                </button>
                            @endforeach
                        </div>
                        <small class="text-danger error mt-1 d-block" id="attendance_code_error"></small>
                    </div>

                    <!-- Note -->
                    <div class="row g-3 mb-4">
                        <div class="col-md-8">
                            <label for="remarks" class="form-label small fw-bold text-secondary mb-1">
                                <i class="bi bi-chat-left-text me-1"></i>Note (Optional)
                            </label>
                            <input
                                type="text"
                                class="form-control"
                                id="remarks"
                                name="remarks"
                                value="{{ $attendance->remarks ?? '' }}"
                                maxlength="255"
                                placeholder="Add a short note or overtime reason...">
                            <small class="text-danger error mt-1 d-block" id="remarks_error"></small>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                        <a href="{{ route('at.attendance.index', ['date' => $recordDate]) }}" class="btn btn-outline-secondary px-4 py-2 fw-semibold" style="border-radius: 8px;">
                            Cancel
                        </a>
                        <button type="submit" class="btn px-5 py-2 fw-bold shadow-sm" id="updateBtn" style="background-color: #1d3557; color: #fff; border: none; border-radius: 8px;">
                            <i class="bi bi-check-circle me-1"></i> Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<a href="{{ route('at.attendance.index', ['date' => $recordDate]) }}" title="View Attendance List" class="floating-action-btn">
    <i class="bi bi-eye-fill"></i>
</a>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const redirectDate = "{{ $recordDate }}";

        // 1-Click Status Pill Handler
        $(document).on('click', '.at-status-btn', function() {
            const $btn = $(this);
            const code = $btn.data('code');

            $('.at-status-btn').removeClass('active');
            $btn.addClass('active');

            $('#attendance_code').val(String(code)).trigger('change');
        });

        $('#project_id').on('change', function() {
            $(this).removeClass('is-invalid');
            $('#project_id_error').text('');
        });

        $('#attendance_code').on('change', function() {
            $(this).removeClass('is-invalid');
            $('#attendance_code_error').text('');
            const units = $(this).find('option:selected').data('units') || '0.0';
            $('#day_units_display').val(units);
        });

        $('#remarks').on('input', function() {
            $(this).removeClass('is-invalid');
            $('#remarks_error').text('');
        });

        $('#editAttendanceForm').on('submit', function(e) {
            e.preventDefault();
            const form = this;
            if (!formValidation.validate(form)) return;
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            const code = $('#attendance_code').val();
            if (code === '' || code === null) {
                $('#attendance_code').addClass('is-invalid');
                $('#attendance_code_error').text('Attendance Status is required.');
                return false;
            }

            const btn = $('#updateBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Saving...');
            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ route('at.attendance.update', $attendance->id) }}",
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
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('at.attendance.index') }}?date=" + encodeURIComponent(redirectDate);
                        }, 800);
                    } else {
                        btn.prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Save Changes');
                        formValidation.formError(form, response.message || 'Failed to update attendance.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="bi bi-check-circle me-1"></i> Save Changes');
                    $('#nms-loader-overlay').removeClass('active');
                    formValidation.requestError(form, xhr, 'Error updating attendance.');
                }
            });
        });
    });
</script>
@endsection