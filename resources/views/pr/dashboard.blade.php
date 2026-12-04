@extends('at.layouts.app')

@section('content')
<section class="section">
   <!-- Top Statistics Cards -->
   <div class="row g-4 mb-4">
      <!-- Total Registered Staff -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card sales-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Total Registered Staff</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-people-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($totalEmployees ?? 0) }}</h4>
                     <span class="text-muted small pt-1">Active Admins &amp; Workers</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <!-- Today's Present Staff -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card revenue-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Present Today</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-person-check-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($todayPresentCount ?? 0) }}</h4>
                     <span class="text-success small pt-1 fw-semibold">{{ \Carbon\Carbon::parse($today ?? now())->format('d-M-Y') }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <!-- Today's Absent & Pending -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Absent / Not Marked</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-danger-subtle text-danger" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-person-x-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">
                        {{ number_format($todayAbsentCount ?? 0) }}
                        <small class="text-muted fw-normal fs-6">/ {{ number_format($todayUnmarkedCount ?? 0) }} pending</small>
                     </h4>
                     <span class="text-muted small pt-1">Today's status</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <!-- Today's Total Day Units (Including Overtime) -->
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card customers-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Today's Total Day Units</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-warning-subtle text-warning" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-calendar2-check-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format((float) ($todayDayUnits ?? 0), 1) }}</h4>
                     <span class="text-muted small pt-1">Includes half-day &amp; overtime</span>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>

   <!-- Recent Attendance Table Preview -->
   <div class="row">
      <div class="col-12">
         <div class="card shadow-sm border-0 p-4" style="border-radius: 12px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
               <h5 class="fw-bold text-dark mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Recent Attendance Entries</h5>
               <div class="d-flex flex-wrap gap-2">
                  <a href="{{ route('at.attendance.create') }}" class="btn btn-sm px-3" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                     <i class="bi bi-plus-lg me-1"></i> Mark Attendance
                  </a>
                  <a href="{{ route('at.attendance.index') }}" class="btn btn-sm btn-outline-primary px-3" style="border-radius: 6px; font-weight: 600;">
                     Daily List
                  </a>
                  <a href="{{ route('at.report.monthly') }}" class="btn btn-sm btn-outline-secondary px-3" style="border-radius: 6px; font-weight: 600;">
                     Monthly Report
                  </a>
               </div>
            </div>
            <div class="table-responsive">
               <table class="table table-hover align-middle">
                  <thead class="table-light">
                     <tr>
                        <th>Employee / Labour</th>
                        <th>Designation</th>
                        <th>Date</th>
                        <th>Attendance Status</th>
                        <th class="text-center">Day Units</th>
                     </tr>
                  </thead>
                  <tbody>
                     @forelse($recentAttendances ?? [] as $att)
                     @php
                     $meta = $statusMeta[$att->attendance_code] ?? ['label' => 'Unknown', 'badge' => 'secondary'];
                     $fullName = trim(($att->user->first_name ?? '') . ' ' . ($att->user->last_name ?? ''));
                     $isAdmin = isset($att->user->role) && (int) $att->user->role === 2;
                     @endphp
                     <tr>
                        <td>
                           <div class="fw-bold text-dark">
                              @if(!empty($att->user->employee_code))
                              <span class="badge bg-light text-dark border me-1">{{ $att->user->employee_code }}</span>
                              @endif
                              {{ $fullName ?: 'N/A' }}
                              @if($isAdmin)
                              <span class="badge bg-info-subtle text-info border ms-1">Admin</span>
                              @endif
                           </div>
                        </td>
                        <td>{{ $att->user->designation ?? '-' }}</td>
                        <td>{{ $att->attendance_date ? $att->attendance_date->format('d-M-Y') : '-' }}</td>
                        <td><span class="badge bg-{{ $meta['badge'] }}">{{ $meta['label'] }}</span></td>
                        <td class="text-center fw-bold">{{ number_format((float) $att->day_units, 1) }}</td>
                     </tr>
                     @empty
                     <tr>
                        <td colspan="5" class="text-center text-muted py-4">No attendance records found. Start by marking daily attendance!</td>
                     </tr>
                     @endforelse
                  </tbody>
               </table>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection