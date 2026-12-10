@extends('ps.layouts.app')

@section('styles')
<style>
   .ps-dashboard {
      display: grid;
      gap: 1rem;
   }

   .ps-dashboard-header,
   .ps-dashboard-metric,
   .ps-dashboard-card {
      background: var(--bs-body-bg);
      border: 1px solid var(--bs-border-color-translucent);
      border-radius: 14px;
   }

   .ps-dashboard-header {
      padding: 10px 14px;
   }

   .ps-dashboard-card-header {
      padding: 1rem clamp(1rem, 2vw, 1.5rem);
      border-bottom: 1px solid var(--bs-border-color-translucent);
   }

   .ps-dashboard-header .view-page-title {
      font-size: 1.02rem;
      font-weight: 700;
   }

   .ps-dashboard h2 {
      font-size: 0.92rem;
      font-weight: 700;
   }

   .ps-dashboard-action {
      height: 32px;
      min-height: 32px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.375rem;
      font-size: 0.78rem;
      font-weight: 600;
      border-radius: 8px;
   }

   .ps-dashboard .view-page-action {
      height: 32px;
      min-height: 32px;
      padding-inline: 0.875rem;
      font-size: 0.78rem;
   }

   .ps-dashboard-metrics {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 0.75rem;
   }

   .ps-dashboard-metric {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      gap: 0.75rem;
      padding: clamp(0.75rem, 2vw, 1.25rem);
   }

   .ps-dashboard-metric-icon {
      display: grid;
      width: 2.25rem;
      height: 2.25rem;
      flex: none;
      place-items: center;
      border-radius: 0.625rem;
   }

   .ps-dashboard-metric dt {
      color: var(--bs-secondary-color);
      font-size: 0.8125rem;
      font-weight: 600;
   }

   .ps-dashboard-metric dd {
      margin: 0;
      color: var(--bs-emphasis-color);
      font-size: 1.4rem;
      font-weight: 700;
      line-height: 1.2;
      font-variant-numeric: tabular-nums;
   }

   .ps-dashboard-charts {
      display: grid;
      grid-template-columns: 1fr;
      gap: 1rem;
   }

   @media (min-width: 768px) {
      .ps-dashboard-metrics {
         grid-template-columns: repeat(4, minmax(0, 1fr));
      }
   }

   @media (min-width: 992px) {
      .ps-dashboard-charts {
         grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
      }
   }

   .ps-dashboard-card-body {
      padding: 1.25rem clamp(1rem, 2vw, 1.5rem);
   }

   .ps-donut-wrap {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 1.5rem;
   }

   .ps-donut-ring {
      position: relative;
      width: 170px;
      height: 170px;
      flex: none;
   }

   .ps-donut-ring svg {
      width: 100%;
      height: 100%;
      transform: rotate(-90deg);
   }

   .ps-donut-center {
      position: absolute;
      inset: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      pointer-events: none;
   }

   .ps-donut-center-val {
      font-size: 1.65rem;
      font-weight: 700;
      color: var(--bs-emphasis-color);
      line-height: 1.1;
   }

   .ps-donut-center-lbl {
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--bs-secondary-color);
   }

   .ps-legend-list {
      display: grid;
      gap: 0.65rem;
      min-width: 180px;
      flex: 1;
   }

   .ps-legend-item {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.75rem;
      padding: 0.55rem 0.75rem;
      border-radius: 10px;
      background: var(--bs-tertiary-bg);
      font-size: 0.84rem;
   }

   .ps-legend-dot {
      width: 10px;
      height: 10px;
      border-radius: 50%;
      display: inline-block;
      margin-right: 0.5rem;
   }

   .ps-bar-list {
      display: grid;
      gap: 0.9rem;
   }

   .ps-bar-row-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.85rem;
      margin-bottom: 0.35rem;
   }

   .ps-bar-track {
      height: 10px;
      border-radius: 999px;
      background: var(--bs-tertiary-bg);
      overflow: hidden;
   }

   .ps-bar-fill {
      height: 100%;
      border-radius: 999px;
      transition: width 0.45s ease;
   }

   .ps-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
      gap: 0.75rem;
      margin-top: 1.25rem;
      padding-top: 1rem;
      border-top: 1px solid var(--bs-border-color-translucent);
   }

   .ps-mini-stat {
      padding: 0.75rem 1rem;
      border-radius: 10px;
      background: var(--bs-tertiary-bg);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
   }
</style>
@endsection

@section('content')
@php
$total = (int) ($totalProjects ?? 0);
$active = (int) ($activeProjects ?? 0);
$inactive = (int) ($inactiveProjects ?? 0);
$ongoing = (int) ($ongoingProjects ?? 0);
$scheduled = (int) ($scheduledProjects ?? 0);
$totalBudget = (float) ($totalContractValue ?? 0);
$activeBudget = (float) ($activeContractValue ?? 0);
$receivedTotal = (float) ($totalReceivedPayments ?? 0);
$pendingTotal = (float) ($pendingReceivable ?? 0);
$assignedIncharges = (int) ($assignedInchargesCount ?? 0);
$activeRate = $total > 0 ? round(($active / $total) * 100) : 0;

$circumference = 339.29;
$activeDash = $total > 0 ? ($active / $total) * $circumference : 0;
$inactiveDash = $total > 0 ? ($inactive / $total) * $circumference : 0;

$typeRows = collect($projectsByType ?? []);
$maxTypeCount = max(1, (int) ($typeRows->max('total') ?? 1));
$barColors = ['#2c6f9b', '#16a34a', '#d97706', '#6366f1', '#0891b2', '#64748b'];
$recentRows = collect($recentPayments ?? []);
@endphp

<div class="ps-dashboard">
   <header class="view-page-header ps-dashboard-header shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h1 class="view-page-title mb-0 d-flex align-items-center gap-1">
         <i class="bi bi-kanban-fill text-primary me-1" aria-hidden="true"></i>
         <span>Projects Dashboard</span>
      </h1>
      <div class="d-flex flex-wrap align-items-center gap-2">
         <a href="{{ route('ps.project-payments.index') }}" class="btn btn-outline-success ps-dashboard-action px-3">
            <i class="bi bi-cash-coin" aria-hidden="true"></i> Project Payments
         </a>
         <a href="{{ route('ps.projects.index') }}" class="btn btn-outline-secondary ps-dashboard-action px-3">
            <i class="bi bi-list-ul" aria-hidden="true"></i> All Projects
         </a>
         <a href="{{ route('ps.projects.create') }}" class="btn view-page-action ps-dashboard-action">
            <i class="bi bi-plus-lg" aria-hidden="true"></i> Add Project
         </a>
      </div>
   </header>

   <section class="ps-dashboard-metrics" aria-label="Project summary">
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-primary-subtle text-primary-emphasis" aria-hidden="true"><i class="bi bi-buildings"></i></span>
         <dl class="mb-0">
            <dt>Active / Total Sites</dt>
            <dd>{{ $active }} <span class="fs-6 fw-normal text-body-secondary">/ {{ $total }}</span></dd>
         </dl>
      </div>
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-success-subtle text-success-emphasis" aria-hidden="true"><i class="bi bi-cash-stack"></i></span>
         <dl class="mb-0">
            <dt>Received (Clients)</dt>
            <dd class="text-success">₹{{ number_format($receivedTotal, 0) }}</dd>
         </dl>
      </div>
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-warning-subtle text-warning-emphasis" aria-hidden="true"><i class="bi bi-hourglass-split"></i></span>
         <dl class="mb-0">
            <dt>Pending Receivable</dt>
            <dd>₹{{ number_format($pendingTotal, 0) }}</dd>
         </dl>
      </div>
      <div class="ps-dashboard-metric">
         <span class="ps-dashboard-metric-icon bg-info-subtle text-info-emphasis" aria-hidden="true"><i class="bi bi-person-badge"></i></span>
         <dl class="mb-0">
            <dt>Site Incharges (Active)</dt>
            <dd>{{ $assignedIncharges }} / {{ $active }}</dd>
         </dl>
      </div>
   </section>

   <section class="ps-dashboard-charts" aria-label="Project analytics charts">
      <article class="ps-dashboard-card">
         <header class="ps-dashboard-card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><i class="bi bi-pie-chart-fill text-primary me-1" aria-hidden="true"></i> Status Overview</h2>
            <span class="badge bg-primary-subtle text-primary-emphasis rounded-pill">{{ $activeRate }}% Active</span>
         </header>
         <div class="ps-dashboard-card-body">
            <div class="ps-donut-wrap">
               <div class="ps-donut-ring" role="img" aria-label="Active vs Inactive projects chart">
                  <svg viewBox="0 0 132 132">
                     <circle cx="66" cy="66" r="54" fill="none" stroke="var(--bs-tertiary-bg)" stroke-width="16" />
                     @if($total > 0)
                     <circle cx="66" cy="66" r="54" fill="none" stroke="#16a34a" stroke-width="16"
                        stroke-dasharray="{{ number_format($activeDash, 2, '.', '') }} {{ $circumference }}"
                        stroke-dashoffset="0" />
                     <circle cx="66" cy="66" r="54" fill="none" stroke="#64748b" stroke-width="16"
                        stroke-dasharray="{{ number_format($inactiveDash, 2, '.', '') }} {{ $circumference }}"
                        stroke-dashoffset="-{{ number_format($activeDash, 2, '.', '') }}" />
                     @endif
                  </svg>
                  <div class="ps-donut-center">
                     <span class="ps-donut-center-val">{{ $total }}</span>
                     <span class="ps-donut-center-lbl">Total Sites</span>
                  </div>
               </div>

               <div class="ps-legend-list">
                  <div class="ps-legend-item">
                     <span><i class="ps-legend-dot" style="background:#16a34a;"></i>Active Sites</span>
                     <strong>{{ $active }}</strong>
                  </div>
                  <div class="ps-legend-item">
                     <span><i class="ps-legend-dot" style="background:#64748b;"></i>Completed / Inactive</span>
                     <strong>{{ $inactive }}</strong>
                  </div>
                  <div class="ps-legend-item">
                     <span><i class="ps-legend-dot" style="background:#2c6f9b;"></i>Ongoing (No End Date)</span>
                     <strong>{{ $ongoing }}</strong>
                  </div>
               </div>
            </div>
         </div>
      </article>

      <article class="ps-dashboard-card">
         <header class="ps-dashboard-card-header d-flex justify-content-between align-items-center">
            <h2 class="mb-0"><i class="bi bi-bar-chart-fill text-primary me-1" aria-hidden="true"></i> Projects by Category</h2>
            <a href="{{ route('ps.projects.index') }}" class="small fw-semibold text-primary text-decoration-none">Manage ›</a>
         </header>
         <div class="ps-dashboard-card-body">
            @if($typeRows->isNotEmpty())
            <div class="ps-bar-list">
               @foreach($typeRows as $idx => $row)
               @php
               $count = (int) $row->total;
               $pct = round(($count / $maxTypeCount) * 100);
               $share = $total > 0 ? round(($count / $total) * 100) : 0;
               $color = $barColors[$idx % count($barColors)];
               @endphp
               <div>
                  <div class="ps-bar-row-top">
                     <span class="fw-semibold">{{ $row->type_name }}</span>
                     <span class="text-body-secondary small">{{ $count }} ({{ $share }}%)</span>
                  </div>
                  <div class="ps-bar-track">
                     <div class="ps-bar-fill" style="width: {{ $pct }}%; background-color: {{ $color }};"></div>
                  </div>
               </div>
               @endforeach
            </div>
            @else
            <div class="text-center py-4 text-body-secondary">
               <i class="bi bi-bar-chart fs-3 d-block mb-1" aria-hidden="true"></i>
               <span class="small">No category data available yet.</span>
            </div>
            @endif

            <div class="ps-summary-strip">
               <div class="ps-mini-stat">
                  <span class="small text-body-secondary fw-semibold">Total Contract Value</span>
                  <span class="fw-bold">₹{{ number_format($totalBudget, 0) }}</span>
               </div>
               <div class="ps-mini-stat">
                  <span class="small text-body-secondary fw-semibold">Active Sites Budget</span>
                  <span class="fw-bold">₹{{ number_format($activeBudget, 0) }}</span>
               </div>
               <div class="ps-mini-stat">
                  <span class="small text-body-secondary fw-semibold">Scheduled End Date</span>
                  <span class="fw-bold">{{ $scheduled }}</span>
               </div>
            </div>
         </div>
      </article>
   </section>

   <!-- Recent Project Receipts -->
   <article class="ps-dashboard-card">
      <header class="ps-dashboard-card-header d-flex justify-content-between align-items-center">
         <h2 class="mb-0"><i class="bi bi-receipt text-success me-1" aria-hidden="true"></i> Recent Project Receipts</h2>
         <a href="{{ route('ps.project-payments.index') }}" class="small fw-semibold text-primary text-decoration-none">View All ›</a>
      </header>
      <div class="ps-dashboard-card-body p-0">
         @if($recentRows->isNotEmpty())
         <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
               <thead>
                  <tr>
                     <th class="ps-4">Receipt</th>
                     <th>Project / Site</th>
                     <th>Date</th>
                     <th>Mode &amp; Account</th>
                     <th class="text-end pe-4">Amount (₹)</th>
                  </tr>
               </thead>
               <tbody>
                  @foreach($recentRows as $pay)
                  <tr>
                     <td class="ps-4">
                        <span class="fw-semibold">{{ $pay->receipt_no ?? ('#' . $pay->id) }}</span>
                        @if(!empty($pay->payment_type))
                        <span class="badge bg-info-subtle text-info-emphasis ms-1">{{ $pay->payment_type }}</span>
                        @endif
                     </td>
                     <td>{{ $pay->project->project_name ?? 'NA' }}</td>
                     <td class="text-body-secondary small">{{ $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d-m-Y') : '-' }}</td>
                     <td class="small">
                        <span>{{ $pay->payment_mode ?? 'Bank Transfer' }}</span>
                        @if($pay->companyAccount)
                        <span class="text-body-secondary">({{ $pay->companyAccount->bank_name }})</span>
                        @endif
                     </td>
                     <td class="text-end pe-4 fw-bold text-success">₹{{ number_format((float) $pay->amount, 2) }}</td>
                  </tr>
                  @endforeach
               </tbody>
            </table>
         </div>
         @else
         <div class="text-center py-4 text-body-secondary">
            <i class="bi bi-cash-coin fs-3 d-block mb-1" aria-hidden="true"></i>
            <span class="small">No client payments recorded yet.</span>
         </div>
         @endif
      </div>
   </article>
</div>
@endsection