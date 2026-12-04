@extends('at.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-pencil-square text-primary me-2"></i>Edit Attendance Entry
                    </h5>
                    <a href="{{ route('at.attendance.index', ['date' => optional($attendance->attendance_date)->toDateString()]) }}" class="btn btn-outline-secondary btn-sm px-3" style="border-radius: 6px; font-weight: 600;">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>

                @php
                $empName = trim(($attendance->user->first_name ?? '') . ' ' . ($attendance->user->last_name ?? ''));
                $empCode = $attendance->user->employee_code ?? '';
                $empDesig = $attendance->user->designation ?? '';
                $isAdmin = isset($attendance->user->role) && (int) $attendance->user->role === 2;
                $recordDate = optional($attendance->attendance_date)->toDateString() ?? $maxDate;
                $currentCode = (int) $attendance->attendance_code;
                $currentUnits = number_format((float) $attendance->day_units, 1);
                @endphp

                <form id="editAttendanceForm" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="row g-3 align-items-center mb-4 pb-3 border-bottom">
                        <div class="col-md-4">
                            <div class="input-floating-wrap">
                                <input
                                    type="text"
                                    class="form-control bg-light"
                                    value="{{ $empName ?: 'N/A' }}{{ $isAdmin ? ' [Admin]' : '' }}{{ $empCode ? ' (' . $empCode . ')' : '' }}"
                                    readonly>
                                <label class="form-label-joint">Employee / User</label>
                            </div>
                            @if($empDesig)
                            <small class="text-muted d-block mt-1">{{ $empDesig }}</small>
                            @endif
                        </div>

                        <div class="col-md-3">
                            <div class="input-floating-wrap">
                                <input
                                    type="date"
                                    class="form-control bg-light no-type-date"
                                    id="edit_attendance_date"
                                    value="{{ $recordDate }}"
                                    min="{{ $minDate }}"
                                    max="{{ $maxDate }}"
                                    readonly>
                                <label class="form-label-joint">Attendance Date</label>
                            </div>
                        </div>

                        <div class="col-md-3">
                            <div class="input-floating-wrap">
                                <select name="attendance_code" id="attendance_code" class="form-select" required>
                                    @foreach($statusMeta as $code => $meta)
                                    <option
                                        value="{{ $code }}"
                                        data-units="{{ number_format((float) $meta['units'], 1) }}"
                                        {{ $currentCode === (int) $code ? 'selected' : '' }}>
                                        {{ $meta['label'] }}
                                    </option>
                                    @endforeach
                                </select>
                                <label class="form-label-joint">Attendance Status*</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="attendance_code_error"></small>
                        </div>

                        <div class="col-md-2">
                            <div class="input-floating-wrap">
                                <input
                                    type="text"
                                    class="form-control text-center fw-bold bg-light"
                                    id="day_units_display"
                                    value="{{ $currentUnits }}"
                                    readonly
                                    tabindex="-1">
                                <label class="form-label-joint">Day Units</label>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="input-floating-wrap">
                                <input
                                    type="text"
                                    class="form-control"
                                    id="remarks"
                                    name="remarks"
                                    value="{{ $attendance->remarks ?? '' }}"
                                    maxlength="255"
                                    placeholder=" ">
                                <label class="form-label-joint">Remarks / OT Note</label>
                            </div>
                            <small class="text-danger error mt-1 d-block" id="remarks_error"></small>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="{{ route('at.attendance.index', ['date' => $recordDate]) }}" class="btn btn-secondary px-4 py-2" style="border-radius:6px; font-weight:600; font-size:13px;">
                            CANCEL
                        </a>
                        <button type="submit" class="btn px-5 py-2" id="updateBtn" style="background-color: #334e68; color: #fff; border: none; border-radius: 6px; font-weight: 600; font-size: 13px;">
                            UPDATE ENTRY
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
            $('.error').html('');
            $('.form-control, .form-select').removeClass('is-invalid');

            const code = $('#attendance_code').val();
            if (code === '' || code === null) {
                $('#attendance_code').addClass('is-invalid');
                $('#attendance_code_error').text('Please select an attendance status.');
                return false;
            }

            const btn = $('#updateBtn');
            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>UPDATING...');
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
                        } else {
                            alert(response.message);
                        }
                        setTimeout(() => {
                            window.location.href = "{{ route('at.attendance.index') }}?date=" + encodeURIComponent(redirectDate);
                        }, 800);
                    } else {
                        btn.prop('disabled', false).text('UPDATE ENTRY');
                        if (typeof showAlert === 'function') {
                            showAlert('danger', response.message || 'Failed to update attendance.');
                        }
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).text('UPDATE ENTRY');
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }

                    if (xhr.status === 422 && xhr.responseJSON?.errors) {
                        const errors = xhr.responseJSON.errors;
                        if (errors.attendance_code) {
                            $('#attendance_code').addClass('is-invalid');
                            $('#attendance_code_error').text(errors.attendance_code[0]);
                        }
                        if (errors.remarks) {
                            $('#remarks').addClass('is-invalid');
                            $('#remarks_error').text(errors.remarks[0]);
                        }
                    }

                    const errorMsg = xhr.responseJSON?.message || 'Error updating attendance.';
                    if (typeof showAlert === 'function') {
                        showAlert('danger', errorMsg);
                    } else {
                        alert(errorMsg);
                    }
                }
            });
        });
    });
</script>
@endsection