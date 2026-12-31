@extends('shared.layouts.app')

@section('styles')
<style>
   .ps-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
   }

   .ps-metric-card {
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

   .ps-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .ps-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .ps-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .ps-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .ps-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .ps-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .ps-metric-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
   }

   .ps-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .ps-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      overflow: hidden;
      height: 100%;
   }

   .ps-chart-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      padding: 14px 20px;
      border-bottom: 1px solid #f1f5f9;
   }

   .ps-chart-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .ps-chart-body {
      padding: 18px 20px;
   }

   .ps-chart-wrap {
      position: relative;
      height: 220px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   .ps-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
      gap: 10px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #f1f5f9;
   }

   .ps-mini-stat {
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
   [data-theme="dark"] .ps-metric-card,
   [data-theme="dark"] .ps-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .ps-metric-val,
   [data-theme="dark"] .ps-chart-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .ps-chart-header,
   [data-theme="dark"] .ps-summary-strip {
      border-color: rgba(255, 255, 255, 0.1);
   }

   [data-theme="dark"] .ps-mini-stat {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.1);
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

$typeRows = collect($projectsByType ?? []);
$typeLabels = $typeRows->pluck('type_name')->values();
$typeCounts = $typeRows->pluck('total')->map(fn ($v) => (int) $v)->values();
@endphp

<section class="section">
   <!-- Top Metric Cards (4-Column Grid) -->
   <div class="ps-metrics-grid mb-3">
      <div class="ps-metric-card" data-accent="blue">
         <div>
            <div class="ps-metric-lbl">Active / Total Sites</div>
            <div class="ps-metric-val">{{ $active }} <span class="fs-6 fw-semibold text-secondary">/ {{ $total }}</span></div>
         </div>
         <div class="ps-metric-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-buildings" aria-hidden="true"></i>
         </div>
      </div>

      <div class="ps-metric-card" data-accent="green">
         <div>
            <div class="ps-metric-lbl">Received (Clients)</div>
            <div class="ps-metric-val text-success">₹{{ number_format($receivedTotal, 0) }}</div>
         </div>
         <div class="ps-metric-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="bi bi-cash-stack" aria-hidden="true"></i>
         </div>
      </div>

      <div class="ps-metric-card" data-accent="amber">
         <div>
            <div class="ps-metric-lbl">Pending Receivable</div>
            <div class="ps-metric-val">₹{{ number_format($pendingTotal, 0) }}</div>
         </div>
         <div class="ps-metric-icon" style="background: #fef3c7; color: #d97706;">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
         </div>
      </div>

      <div class="ps-metric-card" data-accent="navy">
         <div>
            <div class="ps-metric-lbl">Site Incharges (Active)</div>
            <div class="ps-metric-val">{{ $assignedIncharges }} / {{ $active }}</div>
         </div>
         <div class="ps-metric-icon" style="background: #e0e7ff; color: #1d3557;">
            <i class="bi bi-person-badge" aria-hidden="true"></i>
         </div>
      </div>
   </div>

   <!-- Analytics Charts Row -->
   <div class="row g-3 mb-4">
      <div class="col-lg-5">
         <div class="ps-chart-card">
            <div class="ps-chart-header">
               <h2 class="ps-chart-title">
                  <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Site Status Breakdown
               </h2>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  {{ $activeRate }}% Active
               </span>
            </div>
            <div class="ps-chart-body">
               <div class="ps-chart-wrap">
                  <canvas id="psStatusDonutChart"></canvas>
               </div>
               <div class="ps-summary-strip">
                  <div class="ps-mini-stat">
                     <span class="small text-secondary fw-semibold">Ongoing (No End Date)</span>
                     <span class="fw-bold">{{ $ongoing }}</span>
                  </div>
                  <div class="ps-mini-stat">
                     <span class="small text-secondary fw-semibold">Inactive / Closed</span>
                     <span class="fw-bold">{{ $inactive }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-lg-7">
         <div class="ps-chart-card">
            <div class="ps-chart-header">
               <h2 class="ps-chart-title">
                  <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Projects by Category
               </h2>
               <a href="{{ route('ps.projects.index') }}" class="small fw-semibold text-primary text-decoration-none">Manage ›</a>
            </div>
            <div class="ps-chart-body">
               @if($typeRows->isNotEmpty())
               <div class="ps-chart-wrap">
                  <canvas id="psCategoryBarChart"></canvas>
               </div>
               @else
               <div class="ps-chart-wrap flex-column text-secondary">
                  <i class="bi bi-bar-chart fs-3 mb-1" aria-hidden="true"></i>
                  <span class="small">No category data available yet.</span>
               </div>
               @endif

               <div class="ps-summary-strip">
                  <div class="ps-mini-stat">
                     <span class="small text-secondary fw-semibold">Total Contract Value</span>
                     <span class="fw-bold">₹{{ number_format($totalBudget, 0) }}</span>
                  </div>
                  <div class="ps-mini-stat">
                     <span class="small text-secondary fw-semibold">Active Sites Budget</span>
                     <span class="fw-bold">₹{{ number_format($activeBudget, 0) }}</span>
                  </div>
                  <div class="ps-mini-stat">
                     <span class="small text-secondary fw-semibold">Scheduled End Date</span>
                     <span class="fw-bold">{{ $scheduled }}</span>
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
      const activeSites = Number("{{ $active }}");
      const inactiveSites = Number("{{ $inactive }}");
      const categoryLabels = @json($typeLabels);
      const categoryCounts = @json($typeCounts);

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

      const donutCtx = document.getElementById('psStatusDonutChart');
      if (donutCtx) {
         donutChart = new Chart(donutCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
               labels: ['Active Sites', 'Inactive Sites'],
               datasets: [{
                  data: [activeSites, inactiveSites],
                  backgroundColor: ['#16a34a', '#94a3b8'],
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

      const barCtx = document.getElementById('psCategoryBarChart');
      if (barCtx && categoryLabels.length > 0) {
         barChart = new Chart(barCtx.getContext('2d'), {
            type: 'bar',
            data: {
               labels: categoryLabels,
               datasets: [{
                  label: 'Projects',
                  data: categoryCounts,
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
                        precision: 0,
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