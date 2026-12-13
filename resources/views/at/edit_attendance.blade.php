@extends('at.layouts.app')

@section('styles')
<style>
    .at-edit-page .form-control[readonly] {
        background: var(--bs-tertiary-bg);
    }

    .at-edit-page .form-control:focus:not(.is-invalid),
    .at-edit-page .form-select:focus:not(.is-invalid) {
        border-color: #6b9cdc !important;
        box-shadow: 0 0 0 .2rem rgba(13, 110, 253, .2);
    }

    .at-edit-page .btn:focus-visible {
        outline: 2px solid #377bd0;
        outline-offset: 2px;
    }

    .at-edit-page .error:empty {
        display: none !important;
    }

    .at-status-btn {
        min-height: 60px;
        border-radius: 10px;
        color: var(--bs-body-color);
        background: var(--bs-body-bg);
        border: 1px solid var(--bs-border-color);
        transition: background-color 0.14s ease, border-color 0.14s ease;
    }

    .at-status-btn:hover,
    .at-status-btn.active {
        color: var(--bs-primary-text-emphasis);
        background: var(--bs-primary-bg-subtle);
        border-color: var(--bs-primary-border-subtle);
    }

    .at-status-btn.active {
        box-shadow: inset 0 0 0 1px var(--bs-primary-border-subtle);
    }

    .at-status-btn .at-status-check {
        visibility: hidden;
    }

    .at-status-btn.active .at-status-check {
        visibility: visible;
    }

    .at-edit-page .at-edit-save {
        --bs-btn-color: #fff;
        --bs-btn-bg: #334e68;
        --bs-btn-border-color: #334e68;
        --bs-btn-hover-color: #fff;
        --bs-btn-hover-bg: #28476e;
        --bs-btn-hover-border-color: #28476e;
        --bs-btn-active-color: #fff;
        --bs-btn-active-bg: #162b48;
        --bs-btn-active-border-color: #162b48;
        --bs-btn-disabled-color: #fff;
        --bs-btn-disabled-bg: #334e68;
        --bs-btn-disabled-border-color: #334e68;
    }

    [data-theme="dark"] .at-edit-page .card-soft {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }
</style>
@endsection

@section('content')
@php
$recordDate = optional($attendance->attendance_date)->toDateString() ?? $maxDate;
$currentCode = (int) $attendance->attendance_code;
$currentUnits = number_format((float) $attendance->day_units, 1);
$selectedProjectId = $attendance->project_id;
$workerName = trim(($attendance->user->first_name ?? '') . ' ' . ($attendance->user->last_name ?? ''));
@endphp

<section class="section at-edit-page" aria-labelledby="editAttendanceHeading">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative">
                <form id="editAttendanceForm" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="section-title mt-0 mb-3 fw-bold text-dark d-flex flex-wrap justify-content-between align-items-center gap-2" style="font-size: 15px;">
                        <h1 id="editAttendanceHeading" class="mb-0 fw-bold" style="font-size: 15px;">
                            <i class="bi bi-calendar-check text-primary me-1" aria-hidden="true"></i>Edit Attendance Information
                        </h1>
                        <a href="{{ route('at.attendance.index', ['date' => $recordDate]) }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold text-nowrap" style="height: 32px; display: inline-flex; align-items: center; border-radius: 8px; font-size: 0.78rem;">
                            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>View Attendance
                        </a>
                    </div>

                    @if ($workerName)
                    <div class="d-flex flex-wrap align-items-center gap-2 small text-body-secondary text-break mb-3 pb-2 border-bottom">
                        <span class="fw-semibold text-body">{{ $workerName }}</span>
                        @if (! empty($attendance->user->employee_code))
                        <span class="badge bg-light text-secondary border fw-normal">{{ $attendance->user->employee_code }}</span>
                        @endif
                        @if (! empty($attendance->user->designation))
                        <span>&middot; {{ $attendance->user->designation }}</span>
                        @endif
                    </div>
                    @endif

                    <div class="row g-4 mb-4">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="date" class="form-control no-type-date" id="edit_attendance_date"
                                    value="{{ $recordDate }}" min="{{ $minDate }}" max="{{ $maxDate }}" placeholder=" " readonly>
                                <label for="edit_attendance_date" class="form-label-joint">Date</label>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <select name="project_id" id="project_id" class="form-select text-truncate w-100" aria-describedby="project_id_error">
                                    <option value="">General / Unassigned</option>
                                    @foreach (($projects ?? collect()) as $project)
                                    <option value="{{ $project->id }}" @selected((string) $selectedProjectId===(string) $project->id)>
                                        {{ $project->project_name }}
                                    </option>
                                    @endforeach
                                </select>
                                <label for="project_id" class="form-label-joint">Site or Project</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="project_id_error"></small>
                        </div>

                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="day_units_display" value="{{ $currentUnits }}"
                                    placeholder=" " readonly tabindex="-1" aria-describedby="attendanceUnitsHelp">
                                <label for="day_units_display" class="form-label-joint">Work Days</label>
                            </div>
                            <small class="text-muted mt-1 d-block" id="attendanceUnitsHelp">Updates when you select a status.</small>
                        </div>
                    </div>

                    <section class="mb-4" aria-labelledby="attendanceStatusHeading">
                        <h2 id="attendanceStatusHeading" class="section-title mb-1" style="font-size: 14px;">Attendance Status*</h2>
                        <p id="attendanceStatusHelp" class="small text-body-secondary mb-3">Select one status.</p>

                        <select name="attendance_code" id="attendance_code" class="form-select d-none" aria-labelledby="attendanceStatusHeading" required>
                            @foreach ($statusMeta as $code => $meta)
                            <option value="{{ $code }}" data-units="{{ number_format((float) $meta['units'], 1) }}" @selected($currentCode===(int) $code)>
                                {{ $meta['label'] }}
                            </option>
                            @endforeach
                        </select>

                        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-2" role="group"
                            aria-labelledby="attendanceStatusHeading" aria-describedby="attendanceStatusHelp attendance_code_error">
                            @foreach ($statusMeta as $code => $meta)
                            @php
                            $statusLabel = match ((int) $code) {
                            0 => 'Absent',
                            1 => 'Present',
                            2 => 'Half Day',
                            3 => 'Overtime',
                            4 => 'Night Overtime',
                            5 => 'Extended Overtime',
                            default => $meta['label'],
                            };
                            @endphp
                            <div class="col">
                                <button type="button" class="btn at-status-btn w-100 h-100 px-3 py-2 text-start {{ $currentCode === (int) $code ? 'active' : '' }}"
                                    data-code="{{ $code }}" aria-pressed="{{ $currentCode === (int) $code ? 'true' : 'false' }}">
                                    <span class="d-flex align-items-center justify-content-between gap-2">
                                        <span class="fw-semibold">{{ $statusLabel }}</span>
                                        <i class="bi bi-check-circle-fill at-status-check" aria-hidden="true"></i>
                                    </span>
                                    <span class="d-block small text-body-secondary">{{ number_format((float) $meta['units'], 1) }} {{ (float) $meta['units'] === 1.0 ? 'day' : 'days' }}</span>
                                </button>
                            </div>
                            @endforeach
                        </div>
                        <small class="text-danger error mt-2 d-block" id="attendance_code_error" role="alert"></small>
                    </section>

                    <div class="row g-4 mb-4">
                        <div class="col-12">
                            <div class="input-floating-wrap">
                                <input type="text" class="form-control" id="remarks" name="remarks" value="{{ $attendance->remarks ?? '' }}"
                                    maxlength="255" placeholder=" " aria-describedby="remarks_error">
                                <label for="remarks" class="form-label-joint">Attendance Note (optional)</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="remarks_error"></small>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('at.attendance.index', ['date' => $recordDate]) }}" class="btn btn-danger px-4 py-2 text-uppercase text-nowrap" style="border-radius: 6px; font-weight: 600; font-size: 13px;">
                            Cancel
                        </a>
                        <button type="submit" class="btn at-edit-save px-5 py-2 text-uppercase text-nowrap" style="border-radius: 6px; font-weight: 600; font-size: 13px;" id="updateBtn">
                            Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const redirectDate = "{{ $recordDate }}";

        // 1-Click Status Pill Handler
        $(document).on('click', '.at-status-btn', function() {
            const $btn = $(this);
            const code = $btn.data('code');

            $('.at-status-btn').removeClass('active').attr('aria-pressed', 'false');
            $btn.addClass('active').attr('aria-pressed', 'true');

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
                $('#attendance_code_error').text('Select an attendance status.');
                $('.at-status-btn').first().trigger('focus');
                return false;
            }

            const btn = $('#updateBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Updating...');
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
                        btn.prop('disabled', false).text('UPDATE');
                        formValidation.formError(form, response.message || 'Failed to update attendance.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('UPDATE');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    const response = xhr.responseJSON;
                    const statusErrors = xhr.status === 422 && response?.errors?.attendance_code;

                    if (!statusErrors) {
                        formValidation.requestError(form, xhr, 'Error updating attendance.');
                        return;
                    }

                    const {
                        attendance_code: messages,
                        ...otherErrors
                    } = response.errors;
                    if (Object.keys(otherErrors).length) {
                        formValidation.requestError(form, {
                            status: xhr.status,
                            responseJSON: {
                                ...response,
                                errors: otherErrors
                            }
                        }, 'Error updating attendance.');
                    } else {
                        formValidation.clear(form);
                    }

                    $('#attendance_code_error').text([messages].flat().join(' '));
                    if (!Object.keys(otherErrors).length) {
                        const statusButton = document.querySelector('.at-status-btn.active') ?? document.querySelector('.at-status-btn');
                        statusButton?.focus();
                    }
                }
            });
        });
    });
</script>
@endsection