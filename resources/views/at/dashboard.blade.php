@extends('at.layouts.app')

@section('content')
<style>
   .at-hero-card {
      border-radius: 16px;
      background: linear-gradient(135deg, #2b4c7e 0%, #1d3557 100%);
      color: #ffffff;
      border: 0;
   }
   .at-stat-card {
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.06);
      transition: transform 0.18s ease, box-shadow 0.18s ease;
   }
   .at-stat-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08) !important;
   }
   .at-stat-icon {
      width: 52px;
      height: 52px;
      font-size: 22px;
      border-radius: 14px;
      flex-shrink: 0;
   }
   .at-table-card {
      border-radius: 16px;
      border: 1px solid rgba(15, 23, 42, 0.06);
   }
   .at-status-pill {
      padding: 6px 12px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 600;
      letter-spacing: 0.2px;
   }
   .at-empty-box {
      padding: 42px 20px;
   }
</style>

<section class="section">
   <!-- Top Quick Action Banner -->
   <div class="card at-hero-card shadow-sm mb-4">
      <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
         <div>
            <div class="d-flex align-items-center gap-2 mb-1">
               <span class="badge bg-white bg-opacity-25 text-white fw-semibold px-3 py-2 rounded-pill">
                  <i class="bi bi-calendar-event me-1"></i>
                  {{ \Carbon\Carbon::parse($today ?? now())->format('d M Y') }}
               </span>
               @if(($todayUnmarkedCount ?? 0) > 0)
                  <span class="badge bg-warning text-dark fw-semibold px-3 py-2 rounded-pill">
                     {{ number_format($todayUnmarkedCount) }} Pending Today
                  </span>
               @else
                  <span class="badge bg-success text-white fw-semibold px-3 py-2 rounded-pill">
                     <i class="bi bi-check-circle me-1"></i> All Marked
                  </span>
               @endif
            </div>
            <h4 class="fw-bold mb-1 mt-2 text-white">Today's Attendance</h4>
            <p class="mb-0 text-white-50 small">
               Mark daily attendance, check who is present, or open the monthly sheet.
            </p>
         </div>

         <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('at.attendance.create') }}" class="btn btn-light text-primary fw-bold px-4 py-2 shadow-sm" style="border-radius: 10px;">
               <i class="bi bi-plus-circle-fill me-2"></i> Take Attendance
            </a>
            <a href="{{ route('at.attendance.index') }}" class="btn btn-outline-light fw-semibold px-3 py-2" style="border-radius: 10px;">
               <i class="bi bi-list-check me-1"></i> Daily List
            </a>
            <a href="{{ route('at.report.monthly') }}" class="btn btn-outline-light fw-semibold px-3 py-2" style="border-radius: 10px;">
               <i class="bi bi-calendar3 me-1"></i> Monthly Sheet
            </a>
         </div>
      </div>
   </div>

   <!-- Top Statistics Cards -->
   <div class="row g-3 g-md-4 mb-4">
      <!-- Total Workers -->
      <div class="col-xxl-3 col-md-6">
         <div class="card at-stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
               <div class="at-stat-icon d-flex align-items-center justify-content-center bg-primary-subtle text-primary">
                  <i class="bi bi-people-fill"></i>
               </div>
               <div>
                  <div class="text-muted small fw-semibold mb-1">Total Workers</div>
                  <h3 class="fw-bold mb-0">{{ number_format($totalEmployees ?? 0) }}</h3>
                  <div class="text-muted small mt-1">Active staff &amp; workers</div>
               </div>
            </div>
         </div>
      </div>

      <!-- Present Today -->
      <div class="col-xxl-3 col-md-6">
         <div class="card at-stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
               <div class="at-stat-icon d-flex align-items-center justify-content-center bg-success-subtle text-success">
                  <i class="bi bi-person-check-fill"></i>
               </div>
               <div>
                  <div class="text-muted small fw-semibold mb-1">Present Today</div>
                  <h3 class="fw-bold text-success mb-0">{{ number_format($todayPresentCount ?? 0) }}</h3>
                  <div class="text-muted small mt-1">Came to work today</div>
               </div>
            </div>
         </div>
      </div>

      <!-- Absent & Pending -->
      <div class="col-xxl-3 col-md-6">
         <div class="card at-stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
               <div class="at-stat-icon d-flex align-items-center justify-content-center bg-danger-subtle text-danger">
                  <i class="bi bi-person-x-fill"></i>
               </div>
               <div>
                  <div class="text-muted small fw-semibold mb-1">Absent &amp; Pending</div>
                  <h3 class="fw-bold mb-0">
                     <span class="text-danger">{{ number_format($todayAbsentCount ?? 0) }}</span>
                     <span class="text-muted fw-normal fs-6 ms-1">/ {{ number_format($todayUnmarkedCount ?? 0) }} pending</span>
                  </h3>
                  <div class="text-muted small mt-1">Not present or not marked</div>
               </div>
            </div>
         </div>
      </div>

      <!-- Total Work Days -->
      <div class="col-xxl-3 col-md-6">
         <div class="card at-stat-card shadow-sm h-100">
            <div class="card-body p-4 d-flex align-items-center gap-3">
               <div class="at-stat-icon d-flex align-items-center justify-content-center bg-warning-subtle text-warning">
                  <i class="bi bi-calendar2-check-fill"></i>
               </div>
               <div>
                  <div class="text-muted small fw-semibold mb-1">Total Work Days</div>
                  <h3 class="fw-bold mb-0">{{ number_format((float) ($todayDayUnits ?? 0), 1) }}</h3>
                  <div class="text-muted small mt-1">Full + Half Day + Overtime</div>
               </div>
            </div>
         </div>
      </div>
   </div>

   <!-- Recent Attendance List -->
   <div class="row">
      <div class="col-12">
         <div class="card at-table-card shadow-sm">
            <div class="card-body p-4">
               <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                  <div>
                     <h5 class="fw-bold mb-0">
                        <i class="bi bi-clock-history text-primary me-2"></i>Recent Attendance List
                     </h5>
                     <small class="text-muted">Latest attendance entries marked for your team</small>
                  </div>
                  <a href="{{ route('at.attendance.index') }}" class="btn btn-sm btn-outline-primary px-3 fw-semibold" style="border-radius: 8px;">
                     View All <i class="bi bi-arrow-right ms-1"></i>
                  </a>
               </div>

               <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0">
                     <thead class="table-light">
                        <tr>
                           <th class="py-3">Worker Name</th>
                           <th class="py-3">Role / Job</th>
                           <th class="py-3">Date</th>
                           <th class="py-3">Status</th>
                           <th class="py-3 text-center">Days</th>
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
                              <td class="py-3">
                                 <div class="fw-bold d-flex align-items-center flex-wrap gap-1">
                                    <span>{{ $fullName ?: 'N/A' }}</span>
                                    @if(!empty($att->user->employee_code))
                                       <span class="badge bg-light text-secondary border fw-normal">{{ $att->user->employee_code }}</span>
                                    @endif
                                    @if($isAdmin)
                                       <span class="badge bg-info-subtle text-info border">Admin</span>
                                    @endif
                                 </div>
                              </td>
                              <td class="py-3 text-muted">{{ $att->user->designation ?? '-' }}</td>
                              <td class="py-3">{{ $att->attendance_date ? $att->attendance_date->format('d M Y') : '-' }}</td>
                              <td class="py-3">
                                 <span class="badge at-status-pill bg-{{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                              </td>
                              <td class="py-3 text-center fw-bold fs-6">{{ number_format((float) $att->day_units, 1) }}</td>
                           </tr>
                        @empty
                           <tr>
                              <td colspan="5" class="text-center border-0">
                                 <div class="at-empty-box">
                                    <div class="mb-2 text-muted" style="font-size: 36px;">
                                       <i class="bi bi-calendar-check"></i>
                                    </div>
                                    <h6 class="fw-bold mb-1">No attendance marked yet</h6>
                                    <p class="text-muted small mb-3">Click the button below to mark today's attendance in seconds.</p>
                                    <a href="{{ route('at.attendance.create') }}" class="btn btn-primary px-4 fw-semibold" style="border-radius: 10px;">
                                       <i class="bi bi-plus-lg me-1"></i> Take Attendance
                                    </a>
                                 </div>
                              </td>
                           </tr>
                        @endforelse
                     </tbody>
                  </table>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection