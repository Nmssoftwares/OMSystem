@extends('at.layouts.app')

@section('content')
<section class="section">
    <div class="row">
        <div class="col-lg-12">
            <div class="card-soft p-4 bg-white shadow-sm position-relative" style="border-radius: 12px;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-calendar-check text-primary me-2"></i>Daily Attendance List
                    </h5>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('at.attendance.create') }}" class="btn btn-sm px-3" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                            <i class="bi bi-plus-lg me-1"></i> Mark Attendance
                        </a>
                        <a href="#" id="exportExcelBtn" class="btn btn-outline-success btn-sm px-3" style="border-radius: 6px; font-weight: 600;">
                            <i class="bi bi-file-earmark-excel me-1"></i> Excel
                        </a>
                        <a href="#" id="exportPdfBtn" class="btn btn-outline-danger btn-sm px-3" style="border-radius: 6px; font-weight: 600;">
                            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
                        </a>
                    </div>
                </div>

                <!-- Date Filter -->
                <div class="row g-3 align-items-end mb-4 pb-3 border-bottom">
                    <div class="col-md-3">
                        <div class="input-floating-wrap">
                            <input
                                type="date"
                                class="form-control no-type-date"
                                id="filter_attendance_date"
                                name="attendance_date"
                                value="{{ $selectedDate }}"
                                min="{{ $minDate }}"
                                max="{{ $maxDate }}">
                            <label class="form-label-joint">Attendance Date</label>
                        </div>
                        <small class="text-danger error mt-1 d-block" id="filter_date_error"></small>
                    </div>
                </div>

                <!-- DataTable -->
                <div class="table-responsive">
                    <table class="table table-hover align-middle w-100" id="attendanceTable">
                        <thead class="table-light">
                            <tr>
                                <th>Employee / User</th>
                                <th>Date</th>
                                <th>Status</th>
                                <th class="text-center">Day Units</th>
                                <th>Marked By</th>
                                <th>Remarks</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<a href="{{ route('at.attendance.create') }}" title="Mark Attendance" class="floating-action-btn">
    <i class="bi bi-plus-lg"></i>
</a>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const minDate = "{{ $minDate }}";
        const maxDate = "{{ $maxDate }}";
        const pdfBaseUrl = "{{ route('at.attendance.export.pdf') }}";
        const excelBaseUrl = "{{ route('at.attendance.export.excel') }}";

        function syncExportLinks() {
            const currentDate = $('#filter_attendance_date').val() || maxDate;
            $('#exportPdfBtn').attr('href', pdfBaseUrl + '?date=' + encodeURIComponent(currentDate));
            $('#exportExcelBtn').attr('href', excelBaseUrl + '?date=' + encodeURIComponent(currentDate));
        }

        syncExportLinks();

        const table = $('#attendanceTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('at.attendance.datatable') }}",
                type: "GET",
                data: function(d) {
                    d.attendance_date = $('#filter_attendance_date').val() || maxDate;
                }
            },
            order: [
                [0, 'asc']
            ],
            columns: [{
                    data: 'employee_name',
                    name: 'emp.first_name'
                },
                {
                    data: 'formatted_date',
                    name: 'at_attendances.attendance_date'
                },
                {
                    data: 'status_badge',
                    name: 'at_attendances.attendance_code'
                },
                {
                    data: 'day_units_col',
                    name: 'at_attendances.day_units',
                    className: 'text-center'
                },
                {
                    data: 'marked_by_name',
                    name: 'marker.first_name'
                },
                {
                    data: 'remarks',
                    name: 'at_attendances.remarks'
                },
                {
                    data: 'action',
                    name: 'action',
                    orderable: false,
                    searchable: false,
                    className: 'text-center'
                }
            ]
        });

        $('#filter_attendance_date').on('change', function() {
            const val = $(this).val();
            $('#filter_date_error').text('');
            $(this).removeClass('is-invalid');

            if (val && (val < minDate || val > maxDate)) {
                $(this).addClass('is-invalid');
                $('#filter_date_error').text('Date must be between ' + minDate + ' and ' + maxDate + '.');
                return;
            }

            syncExportLinks();
            table.ajax.reload();
        });

        $(document).on('click', '.deleteAttendanceBtn', function() {
            const id = $(this).data('id');
            if (!id) return;

            if (!confirm('Are you sure you want to delete this attendance record?')) {
                return;
            }

            if (typeof $('#nms-loader-overlay').addClass === 'function') {
                $('#nms-loader-overlay').addClass('active');
            }

            $.ajax({
                url: "{{ url('at/attendance') }}/" + id,
                type: "POST",
                data: {
                    _method: 'DELETE',
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    if (response.status === 'success') {
                        if (typeof showAlert === 'function') {
                            showAlert('success', response.message);
                        }
                        table.ajax.reload(null, false);
                    } else if (typeof showAlert === 'function') {
                        showAlert('danger', response.message || 'Could not delete record.');
                    }
                },
                error: function(xhr) {
                    if (typeof $('#nms-loader-overlay').removeClass === 'function') {
                        $('#nms-loader-overlay').removeClass('active');
                    }
                    const msg = xhr.responseJSON?.message || 'Error deleting attendance record.';
                    if (typeof showAlert === 'function') {
                        showAlert('danger', msg);
                    }
                }
            });
        });
    });
</script>
@endsection