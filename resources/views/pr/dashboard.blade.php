@extends('pr.layouts.app')

@section('content')
<section class="section">
   <!-- Month Selector Bar -->
   <div class="row mb-3">
      <div class="col-12">
         <div class="card-soft p-3 bg-white shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2" style="border-radius: 12px;">
            <div>
               <h6 class="fw-bold text-dark mb-0">Payroll Overview &mdash; {{ $monthLabel ?? now()->format('F Y') }}</h6>
               <small class="text-muted">Calculated from active staff daily wage (`current_wage`) and attendance `day_units`</small>
            </div>
            <form method="GET" action="{{ route('pr.dashboard') }}" class="d-flex align-items-center gap-2">
               <input
                  type="month"
                  name="month"
                  class="form-control form-control-sm"
                  value="{{ $selectedMonth ?? now()->format('Y-m') }}"
                  max="{{ $maxMonth ?? now()->format('Y-m') }}"
                  onchange="this.form.requestSubmit()">
            </form>
         </div>
      </div>
   </div>

   <!-- Top Statistics Cards -->
   <div class="row g-4 mb-4">
      <div class="col-xxl-3 col-md-6">
         <div class="card info-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Eligible Active Staff</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-primary-subtle text-primary" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-people-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($totalStaff ?? 0) }}</h4>
                     <span class="text-muted small pt-1">Role Admin &amp; Employee</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-xxl-3 col-md-6">
         <div class="card info-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Month Day Units</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-info-subtle text-info" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-calendar2-check-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format((float) ($totalMonthUnits ?? 0), 1) }}</h4>
                     <span class="text-muted small pt-1">{{ $monthLabel ?? '' }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-xxl-3 col-md-6">
         <div class="card info-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Estimated Gross Wage</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-success-subtle text-success" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-currency-rupee"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">&#8377;{{ number_format((float) ($estimatedGrossPay ?? 0), 2) }}</h4>
                     <span class="text-muted small pt-1">Units &times; Current Wage</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-xxl-3 col-md-6">
         <div class="card info-card shadow-sm border-0 h-100" style="border-radius: 12px;">
            <div class="card-body">
               <h5 class="card-title text-muted small text-uppercase fw-bold">Zero / Missing Wage Rate</h5>
               <div class="d-flex align-items-center">
                  <div class="card-icon rounded-circle d-flex align-items-center justify-content-center bg-warning-subtle text-warning" style="width: 48px; height: 48px; font-size: 20px;">
                     <i class="bi bi-exclamation-triangle-fill"></i>
                  </div>
                  <div class="ps-3">
                     <h4 class="fw-bold text-dark mb-0">{{ number_format($unratedStaffCount ?? 0) }}</h4>
                     <span class="text-muted small pt-1">Staff with rate 0.00</span>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>

   <!-- Staff Wage Calculation Preview -->
   <div class="row">
      <div class="col-12">
         <div class="card shadow-sm border-0 p-4" style="border-radius: 12px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
               <h5 class="fw-bold text-dark mb-0"><i class="bi bi-cash-stack text-primary me-2"></i>Wage Calculation Preview ({{ $monthLabel ?? '' }})</h5>
               <div class="d-flex flex-wrap gap-2">
                  <a href="{{ route('pr.rates.index') }}" class="btn btn-sm btn-outline-primary px-3" style="border-radius: 6px; font-weight: 600;">
                     Wage Rates
                  </a>
                  <a href="{{ route('pr.payroll.index') }}" class="btn btn-sm px-3" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                     Monthly Payroll Sheet
                  </a>
               </div>
            </div>
            <div class="table-responsive">
               <table class="table table-hover align-middle">
                  <thead class="table-light">
                     <tr>
                        <th>Employee / Staff</th>
                        <th>Designation</th>
                        <th class="text-end">Daily Wage</th>
                        <th class="text-center">Day Units</th>
                        <th class="text-end">Gross Wage</th>
                     </tr>
                  </thead>
                  <tbody>
                     @forelse($payrollPreview ?? [] as $item)
                     @php
                     $u = $item['user'];
                     $fullName = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
                     $isAdmin = isset($u->role) && (int) $u->role === 2;
                     @endphp
                     <tr>
                        <td>
                           <div class="fw-bold text-dark">
                              @if(!empty($u->employee_code))
                              <span class="badge bg-light text-dark border me-1">{{ $u->employee_code }}</span>
                              @endif
                              {{ $fullName ?: 'N/A' }}
                              @if($isAdmin)
                              <span class="badge bg-info-subtle text-info border ms-1">Admin</span>
                              @endif
                           </div>
                        </td>
                        <td>{{ $u->designation ?? '-' }}</td>
                        <td class="text-end">&#8377;{{ number_format((float) $item['daily_rate'], 2) }}</td>
                        <td class="text-center fw-bold">{{ number_format((float) $item['day_units'], 1) }}</td>
                        <td class="text-end fw-bold text-success">&#8377;{{ number_format((float) $item['gross_pay'], 2) }}</td>
                     </tr>
                     @empty
                     <tr>
                        <td colspan="5" class="text-center text-muted py-4">No active staff found for payroll calculation.</td>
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