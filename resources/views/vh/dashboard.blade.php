@extends('vh.layouts.app')

@section('styles')
<style>
   .vh-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(215px, 1fr));
      gap: 14px;
   }

   .vh-metric-card {
      background: #ffffff;
      padding: 16px 18px;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-left: 4px solid #1d3557;
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      text-decoration: none;
      color: inherit;
      transition: transform 0.16s ease, box-shadow 0.16s ease;
   }

   .vh-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
      color: inherit;
   }

   .vh-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .vh-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .vh-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .vh-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .vh-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .vh-metric-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
   }

   .vh-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .vh-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      padding: 18px 20px;
      height: 100%;
   }

   .vh-chart-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 14px;
      padding-bottom: 10px;
      border-bottom: 1px solid #f1f5f9;
   }

   .vh-chart-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .vh-chart-wrap {
      position: relative;
      height: 255px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   [data-theme="dark"] .vh-metric-card,
   [data-theme="dark"] .vh-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .vh-metric-val,
   [data-theme="dark"] .vh-chart-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .vh-chart-header {
      border-bottom-color: rgba(255, 255, 255, 0.1);
   }
</style>
@endsection

@section('content')
@php
$active = (int) ($activeVehicles ?? 0);
$total = (int) ($totalVehicles ?? 0);
$owned = (int) ($ownedCount ?? 0);
$rented = (int) ($rentedCount ?? 0);
$kmCount = (int) ($kmVehiclesCount ?? 0);
$hrsCount = (int) ($hrsVehiclesCount ?? 0);
$alerts = (int) ($expiringDocsCount ?? 0);
$assignedCount = (int) ($activeAssignmentsCount ?? 0);
$fuelCost = (float) ($monthlyFuelCost ?? 0);
$expenseCost = (float) ($monthlyExpenseCost ?? 0);
$today = \Illuminate\Support\Carbon::today();
$cutoff = $today->copy()->addDays(30);
@endphp

<!-- TOP METRIC CARDS -->
<div class="vh-metrics-grid mb-3">
   <a href="{{ route('vh.vehicles.index') }}" class="vh-metric-card" data-accent="navy">
      <div>
         <div class="vh-metric-lbl">Active Vehicles</div>
         <div class="vh-metric-val">{{ $active }} <span class="fs-6 fw-semibold text-secondary">/ {{ $total }}</span></div>
         <small class="text-secondary">{{ $owned }} Owned &bull; {{ $rented }} Rented</small>
      </div>
      <div class="vh-metric-icon" style="background: #e0e7ff; color: #1d3557;">
         <i class="bi bi-truck" aria-hidden="true"></i>
      </div>
   </a>

   <a href="{{ route('vh.logs.index') }}" class="vh-metric-card" data-accent="blue">
      <div>
         <div class="vh-metric-lbl">Monthly Fuel Spend</div>
         <div class="vh-metric-val">&#8377;{{ number_format($fuelCost, 0) }}</div>
         <small class="text-secondary">{{ $monthLabel ?? now()->format('F Y') }}</small>
      </div>
      <div class="vh-metric-icon" style="background: #e0f2fe; color: #0284c7;">
         <i class="bi bi-fuel-pump-fill" aria-hidden="true"></i>
      </div>
   </a>

   <a href="{{ route('vh.expenses.index') }}" class="vh-metric-card" data-accent="green">
      <div>
         <div class="vh-metric-lbl">Service &amp; Expenses</div>
         <div class="vh-metric-val text-success">&#8377;{{ number_format($expenseCost, 0) }}</div>
         <small class="text-secondary">Meter: {{ $kmCount }} KM &bull; {{ $hrsCount }} HRS</small>
      </div>
      <div class="vh-metric-icon" style="background: #dcfce7; color: #16a34a;">
         <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
      </div>
   </a>

   <a href="{{ route('vh.assignments.index') }}" class="vh-metric-card" data-accent="amber">
      <div>
         <div class="vh-metric-lbl">Site Assignments &amp; Alerts</div>
         <div class="vh-metric-val">{{ $assignedCount }} <span class="fs-6 fw-semibold text-secondary">Active</span></div>
         <small class="{{ $alerts > 0 ? 'text-warning fw-semibold' : 'text-secondary' }}">
            {{ $alerts }} Doc Renewal(s) in 30d
         </small>
      </div>
      <div class="vh-metric-icon" style="background: #fef3c7; color: #d97706;">
         <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
      </div>
   </a>
</div>

<!-- ANALYTICS CHARTS SECTION -->
<div class="row g-3 mb-3">
   <div class="col-lg-6">
      <div class="vh-chart-card">
         <div class="vh-chart-header">
            <h2 class="vh-chart-title">
               <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Fleet Ownership Breakdown
            </h2>
            <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
               {{ $owned }} Owned / {{ $rented }} Rented
            </span>
         </div>
         <div class="vh-chart-wrap">
            @if(($owned + $rented) > 0)
            <canvas id="vhOwnershipChart"></canvas>
            @else
            <span class="small text-secondary">No vehicle ownership data available yet.</span>
            @endif
         </div>
      </div>
   </div>

   <div class="col-lg-6">
      <div class="vh-chart-card">
         <div class="vh-chart-header">
            <h2 class="vh-chart-title">
               <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Monthly Cost Overview
            </h2>
            <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
               {{ $monthLabel ?? now()->format('F Y') }}
            </span>
         </div>
         <div class="vh-chart-wrap">
            <canvas id="vhMonthlyCostChart"></canvas>
         </div>
      </div>
   </div>
</div>

<!-- ACTIONABLE TABLES: EXPIRING DOCS & RECENT RUNNING LOGS -->
<div class="row g-3 mb-4">
   <div class="col-lg-6">
      <div class="vh-chart-card">
         <div class="vh-chart-header">
            <h2 class="vh-chart-title">
               <i class="bi bi-shield-exclamation text-warning" aria-hidden="true"></i>Document Renewal Alerts (30 Days)
            </h2>
            <a href="{{ route('vh.vehicles.index') }}" class="small text-decoration-none fw-semibold">View All</a>
         </div>
         <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
               <thead class="table-light">
                  <tr>
                     <th>Vehicle</th>
                     <th>Insurance</th>
                     <th>Fitness</th>
                     <th>PUC</th>
                  </tr>
               </thead>
               <tbody>
                  @forelse($expiringVehicles as $veh)
                  @php
                  $fmtDate = function ($dt) use ($today, $cutoff) {
                  if (!$dt) return '<span class="text-muted">-</span>';
                  $c = \Illuminate\Support\Carbon::parse($dt);
                  $cls = $c->lt($today) ? 'text-danger fw-bold' : ($c->lte($cutoff) ? 'text-warning fw-semibold' : 'text-muted');
                  return '<span class="small ' . $cls . '">' . $c->format('d-M-Y') . '</span>';
                  };
                  @endphp
                  <tr>
                     <td>
                        <div class="fw-bold text-dark small">{{ $veh->vehicle_number }}</div>
                        <small class="text-muted">{{ $veh->vehicle_type }}</small>
                     </td>
                     <td>{!! $fmtDate($veh->insurance_expiry) !!}</td>
                     <td>{!! $fmtDate($veh->fitness_expiry) !!}</td>
                     <td>{!! $fmtDate($veh->puc_expiry) !!}</td>
                  </tr>
                  @empty
                  <tr>
                     <td colspan="4" class="text-center text-muted small py-4">No document expiries due within 30 days.</td>
                  </tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>

   <div class="col-lg-6">
      <div class="vh-chart-card">
         <div class="vh-chart-header">
            <h2 class="vh-chart-title">
               <i class="bi bi-speedometer2 text-primary" aria-hidden="true"></i>Recent Running &amp; Fuel Logs
            </h2>
            <a href="{{ route('vh.logs.index') }}" class="small text-decoration-none fw-semibold">View All</a>
         </div>
         <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
               <thead class="table-light">
                  <tr>
                     <th>Date</th>
                     <th>Vehicle</th>
                     <th>Run</th>
                     <th class="text-end">Fuel</th>
                  </tr>
               </thead>
               <tbody>
                  @forelse($recentLogs as $rLog)
                  @php $unit = $rLog->meter_type === \App\Models\VhVehicle::METER_HRS ? 'HRS' : 'KM'; @endphp
                  <tr>
                     <td class="small">{{ \Illuminate\Support\Carbon::parse($rLog->log_date)->format('d-M-Y') }}</td>
                     <td>
                        <div class="fw-bold text-dark small">{{ $rLog->vehicle_number }}</div>
                        @if($rLog->project_name)
                        <small class="text-muted">{{ $rLog->project_name }}</small>
                        @endif
                     </td>
                     <td class="small fw-semibold text-primary">{{ number_format((float) $rLog->meter_run, 1) }} {{ $unit }}</td>
                     <td class="small fw-bold text-end">&#8377;{{ number_format((float) $rLog->fuel_amount, 0) }}</td>
                  </tr>
                  @empty
                  <tr>
                     <td colspan="4" class="text-center text-muted small py-4">No running or fuel logs recorded yet.</td>
                  </tr>
                  @endforelse
               </tbody>
            </table>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   document.addEventListener('DOMContentLoaded', function() {
      const ownedCount = @json($owned);
      const rentedCount = @json($rented);
      const monthlyFuel = @json($fuelCost);
      const monthlyExpense = @json($expenseCost);

      const getPalette = function() {
         const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
         return {
            textColor: isDark ? '#cbd5e1' : '#475569',
            gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)',
            borderColor: isDark ? '#1e293b' : '#ffffff'
         };
      };

      const palette = getPalette();
      let ownershipChart = null;
      let costChart = null;

      const ownershipCtx = document.getElementById('vhOwnershipChart');
      if (ownershipCtx && (ownedCount + rentedCount) > 0) {
         ownershipChart = new Chart(ownershipCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
               labels: ['Owned', 'Rented / Hired'],
               datasets: [{
                  data: [ownedCount, rentedCount],
                  backgroundColor: ['#1d3557', '#0284c7'],
                  hoverOffset: 6,
                  borderWidth: 3,
                  borderColor: palette.borderColor
               }]
            },
            options: {
               responsive: true,
               maintainAspectRatio: false,
               cutout: '66%',
               plugins: {
                  legend: {
                     position: 'bottom',
                     labels: {
                        color: palette.textColor,
                        padding: 16,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        font: {
                           size: 12,
                           weight: '600',
                           family: 'inherit'
                        }
                     }
                  }
               }
            }
         });
      }

      const costCtx = document.getElementById('vhMonthlyCostChart');
      if (costCtx) {
         costChart = new Chart(costCtx.getContext('2d'), {
            type: 'bar',
            data: {
               labels: ['Fuel Cost (₹)', 'Service & Expenses (₹)'],
               datasets: [{
                  label: 'Amount (₹)',
                  data: [monthlyFuel, monthlyExpense],
                  backgroundColor: ['#0284c7', '#16a34a'],
                  borderRadius: 8,
                  maxBarThickness: 56
               }]
            },
            options: {
               responsive: true,
               maintainAspectRatio: false,
               plugins: {
                  legend: {
                     display: false
                  }
               },
               scales: {
                  y: {
                     beginAtZero: true,
                     grid: {
                        color: palette.gridColor
                     },
                     ticks: {
                        color: palette.textColor,
                        font: {
                           size: 11
                        }
                     }
                  },
                  x: {
                     grid: {
                        display: false
                     },
                     ticks: {
                        color: palette.textColor,
                        font: {
                           size: 12,
                           weight: '600'
                        }
                     }
                  }
               }
            }
         });
      }

      const observer = new MutationObserver(function() {
         const updated = getPalette();
         if (ownershipChart) {
            ownershipChart.data.datasets[0].borderColor = updated.borderColor;
            ownershipChart.options.plugins.legend.labels.color = updated.textColor;
            ownershipChart.update();
         }
         if (costChart) {
            costChart.options.scales.y.grid.color = updated.gridColor;
            costChart.options.scales.y.ticks.color = updated.textColor;
            costChart.options.scales.x.ticks.color = updated.textColor;
            costChart.update();
         }
      });

      observer.observe(document.documentElement, {
         attributes: true,
         attributeFilter: ['data-theme']
      });
   });
</script>
@endsection