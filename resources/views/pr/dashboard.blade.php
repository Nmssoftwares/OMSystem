@extends('shared.layouts.app')

@section('styles')
<style>
   .pr-header-bar {
      background: #ffffff;
      padding: 14px 18px;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
   }

   .pr-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
   }

   .pr-metric-card {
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
      transition: transform 0.16s ease, box-shadow 0.16s ease;
   }

   .pr-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .pr-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .pr-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .pr-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .pr-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .pr-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .pr-metric-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
   }

   .pr-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .pr-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      overflow: hidden;
      height: 100%;
   }

   .pr-chart-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 14px 20px;
      border-bottom: 1px solid #f1f5f9;
   }

   .pr-chart-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .pr-chart-body {
      padding: 18px 20px;
   }

   .pr-chart-wrap {
      position: relative;
      height: 220px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   .pr-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
      gap: 10px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #f1f5f9;
   }

   .pr-mini-stat {
      padding: 10px 12px;
      border-radius: 10px;
      background: #f8fafc;
      border: 1px solid #f1f5f9;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
   }

   /* Dark Mode Support */
   [data-theme="dark"] .pr-header-bar,
   [data-theme="dark"] .pr-metric-card,
   [data-theme="dark"] .pr-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .pr-metric-val,
   [data-theme="dark"] .pr-chart-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .pr-chart-header,
   [data-theme="dark"] .pr-summary-strip {
      border-color: rgba(255, 255, 255, 0.1);
   }

   [data-theme="dark"] .pr-mini-stat {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.1);
   }
</style>
@endsection

@section('content')
@php
$staffTotal = (int) ($totalStaff ?? 0);
$unratedStaff = (int) ($unratedStaffCount ?? 0);
$ratedStaff = max(0, $staffTotal - $unratedStaff);
$ratedPercent = $staffTotal > 0 ? round(($ratedStaff / $staffTotal) * 100) : 0;

$monthUnits = (float) ($totalMonthUnits ?? 0);
$grossPay = (float) ($estimatedGrossPay ?? 0);
$cashBalance = (float) ($cashInHandBalance ?? 0);
$avgGrossPerStaff = $staffTotal > 0 ? ($grossPay / $staffTotal) : 0;

$previewCollection = collect($payrollPreview ?? []);
$chartStaffRows = $previewCollection->filter(fn ($row) => (float) ($row['gross_pay'] ?? 0) > 0)->take(8);
$staffChartLabels = $chartStaffRows->map(function ($row) {
$u = $row['user'];
$name = trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? ''));
return $name ?: ($u->employee_code ?? 'Staff');
})->values();
$staffChartAmounts = $chartStaffRows->map(fn ($row) => round((float) ($row['gross_pay'] ?? 0), 2))->values();
@endphp

<section class="section">
   <!-- Top Metric Cards (4-Column Grid matching PS Dashboard) -->
   <div class="pr-metrics-grid mb-3">
      <div class="pr-metric-card" data-accent="blue">
         <div>
            <div class="pr-metric-lbl">Rated / Active Staff</div>
            <div class="pr-metric-val">{{ $ratedStaff }} <span class="fs-6 fw-semibold text-secondary">/ {{ $staffTotal }}</span></div>
         </div>
         <div class="pr-metric-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-people-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pr-metric-card" data-accent="navy">
         <div>
            <div class="pr-metric-lbl">Month Day Units</div>
            <div class="pr-metric-val">{{ number_format($monthUnits, 1) }}</div>
         </div>
         <div class="pr-metric-icon" style="background: #e0e7ff; color: #1d3557;">
            <i class="bi bi-calendar2-check-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pr-metric-card" data-accent="green">
         <div>
            <div class="pr-metric-lbl">Estimated Gross Wage</div>
            <div class="pr-metric-val text-success">₹{{ number_format($grossPay, 0) }}</div>
         </div>
         <div class="pr-metric-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="bi bi-currency-rupee" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pr-metric-card" data-accent="amber">
         <div>
            <div class="pr-metric-lbl">Cash in Hand (PC)</div>
            <div class="pr-metric-val">₹{{ number_format($cashBalance, 0) }}</div>
         </div>
         <div class="pr-metric-icon" style="background: #fef3c7; color: #d97706;">
            <i class="bi bi-wallet2" aria-hidden="true"></i>
         </div>
      </div>
   </div>

   <!-- Analytics Charts Row (Matching PS Dashboard) -->
   <div class="row g-3 mb-4">
      <div class="col-lg-5">
         <div class="pr-chart-card">
            <div class="pr-chart-header">
               <h2 class="pr-chart-title">
                  <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Wage Rate Readiness
               </h2>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  {{ $ratedPercent }}% Rated
               </span>
            </div>
            <div class="pr-chart-body">
               @if($staffTotal > 0)
               <div class="pr-chart-wrap">
                  <canvas id="prRateDonutChart"></canvas>
               </div>
               @else
               <div class="pr-chart-wrap flex-column text-secondary">
                  <i class="bi bi-pie-chart fs-3 mb-1" aria-hidden="true"></i>
                  <span class="small">No active staff available yet.</span>
               </div>
               @endif

               <div class="pr-summary-strip">
                  <div class="pr-mini-stat">
                     <span class="small text-secondary fw-semibold">Wage Rate Set</span>
                     <span class="fw-bold text-success">{{ $ratedStaff }}</span>
                  </div>
                  <div class="pr-mini-stat">
                     <span class="small text-secondary fw-semibold">Zero / Missing Rate</span>
                     <span class="fw-bold {{ $unratedStaff > 0 ? 'text-warning' : '' }}">{{ $unratedStaff }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-lg-7">
         <div class="pr-chart-card">
            <div class="pr-chart-header">
               <h2 class="pr-chart-title">
                  <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Staff Gross Wage Breakdown
               </h2>
               <a href="{{ route('pr.payroll.index') }}" class="small fw-semibold text-primary text-decoration-none">Payroll Sheet ›</a>
            </div>
            <div class="pr-chart-body">
               @if($staffChartLabels->isNotEmpty())
               <div class="pr-chart-wrap">
                  <canvas id="prStaffWageBarChart"></canvas>
               </div>
               @else
               <div class="pr-chart-wrap flex-column text-secondary">
                  <i class="bi bi-bar-chart fs-3 mb-1" aria-hidden="true"></i>
                  <span class="small">No gross wage entries for {{ $monthLabel ?? 'this month' }} yet.</span>
               </div>
               @endif

               <div class="pr-summary-strip">
                  <div class="pr-mini-stat">
                     <span class="small text-secondary fw-semibold">Exact Gross Pay</span>
                     <span class="fw-bold">₹{{ number_format($grossPay, 2) }}</span>
                  </div>
                  <div class="pr-mini-stat">
                     <span class="small text-secondary fw-semibold">Avg / Active Staff</span>
                     <span class="fw-bold">₹{{ number_format($avgGrossPerStaff, 0) }}</span>
                  </div>
                  <div class="pr-mini-stat">
                     <span class="small text-secondary fw-semibold">Petty Cash</span>
                     <span class="fw-bold">₹{{ number_format($cashBalance, 2) }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   document.addEventListener('DOMContentLoaded', function() {
      const ratedStaffCount = @json($ratedStaff);
      const unratedStaffCount = @json($unratedStaff);
      const staffLabels = @json($staffChartLabels);
      const staffAmounts = @json($staffChartAmounts);

      const getThemePalette = function() {
         const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
         return {
            textColor: isDark ? '#cbd5e1' : '#475569',
            gridColor: isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)',
            borderColor: isDark ? '#1e293b' : '#ffffff'
         };
      };

      const palette = getThemePalette();
      let donutChart = null;
      let barChart = null;

      const donutCtx = document.getElementById('prRateDonutChart');
      if (donutCtx && (ratedStaffCount + unratedStaffCount) > 0) {
         donutChart = new Chart(donutCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
               labels: ['Wage Rate Set', 'Missing Rate (₹0)'],
               datasets: [{
                  data: [ratedStaffCount, unratedStaffCount],
                  backgroundColor: ['#16a34a', '#d97706'],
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
                        padding: 14,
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

      const barCtx = document.getElementById('prStaffWageBarChart');
      if (barCtx && staffLabels.length > 0) {
         barChart = new Chart(barCtx.getContext('2d'), {
            type: 'bar',
            data: {
               labels: staffLabels,
               datasets: [{
                  label: 'Gross Wage (₹)',
                  data: staffAmounts,
                  backgroundColor: '#1d3557',
                  borderRadius: 8,
                  maxBarThickness: 52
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
         const updated = getThemePalette();
         if (donutChart) {
            donutChart.data.datasets[0].borderColor = updated.borderColor;
            donutChart.options.plugins.legend.labels.color = updated.textColor;
            donutChart.update();
         }
         if (barChart) {
            barChart.options.scales.y.grid.color = updated.gridColor;
            barChart.options.scales.y.ticks.color = updated.textColor;
            barChart.options.scales.x.ticks.color = updated.textColor;
            barChart.update();
         }
      });

      observer.observe(document.documentElement, {
         attributes: true,
         attributeFilter: ['data-theme']
      });
   });
</script>
@endsection