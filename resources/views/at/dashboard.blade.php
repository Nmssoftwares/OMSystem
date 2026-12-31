@extends('shared.layouts.app')

@section('styles')
<style>
   .at-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
   }

   .at-metric-card {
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

   .at-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .at-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .at-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .at-metric-card[data-accent="red"] {
      border-left-color: #dc2626;
   }

   .at-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .at-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .at-metric-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
   }

   .at-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .at-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      overflow: hidden;
      height: 100%;
   }

   .at-panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      padding: 14px 20px;
      border-bottom: 1px solid #f1f5f9;
   }

   .at-panel-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .at-chart-body {
      padding: 18px 20px;
   }

   .at-chart-wrap {
      position: relative;
      height: 225px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   .at-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 10px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #f1f5f9;
   }

   .at-mini-stat {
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
   [data-theme="dark"] .at-metric-card,
   [data-theme="dark"] .at-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .at-metric-val,
   [data-theme="dark"] .at-panel-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .at-panel-header,
   [data-theme="dark"] .at-summary-strip {
      border-color: rgba(255, 255, 255, 0.1);
   }

   [data-theme="dark"] .at-mini-stat {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.1);
   }
</style>
@endsection

@section('content')
@php
$totalEmployees = (int) ($totalEmployees ?? 0);
$todayPresentCount = (int) ($todayPresentCount ?? 0);
$todayAbsentCount = (int) ($todayAbsentCount ?? 0);
$todayUnmarkedCount = (int) ($todayUnmarkedCount ?? 0);
$todayDayUnits = (float) ($todayDayUnits ?? 0);
$todayMarkedCount = $todayPresentCount + $todayAbsentCount;
@endphp

<section class="section">
   <!-- Top Statistics Cards (4-Column Grid) -->
   <div class="at-metrics-grid mb-3">
      <div class="at-metric-card" data-accent="blue">
         <div>
            <div class="at-metric-lbl">Total Workers</div>
            <div class="at-metric-val">{{ number_format($totalEmployees) }}</div>
         </div>
         <div class="at-metric-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-people-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="at-metric-card" data-accent="green">
         <div>
            <div class="at-metric-lbl">Present Today</div>
            <div class="at-metric-val text-success">{{ number_format($todayPresentCount) }}</div>
         </div>
         <div class="at-metric-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="bi bi-person-check-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="at-metric-card" data-accent="red">
         <div>
            <div class="at-metric-lbl">Absent &amp; Pending</div>
            <div class="at-metric-val">
               <span class="text-danger">{{ number_format($todayAbsentCount) }}</span>
               <span class="fs-6 fw-semibold text-secondary">/ {{ number_format($todayUnmarkedCount) }} pending</span>
            </div>
         </div>
         <div class="at-metric-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-person-x-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="at-metric-card" data-accent="amber">
         <div>
            <div class="at-metric-lbl">Total Work Days</div>
            <div class="at-metric-val">{{ number_format($todayDayUnits, 1) }}</div>
         </div>
         <div class="at-metric-icon" style="background: #fef3c7; color: #d97706;">
            <i class="bi bi-calendar2-check-fill" aria-hidden="true"></i>
         </div>
      </div>
   </div>

   <!-- Analytics Charts Row -->
   <div class="row g-3 mb-4">
      <div class="col-lg-5">
         <div class="at-chart-card">
            <div class="at-panel-header">
               <h2 class="at-panel-title">
                  <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Today's Breakdown
               </h2>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  Total: {{ number_format($totalEmployees) }}
               </span>
            </div>
            <div class="at-chart-body">
               <div class="at-chart-wrap">
                  <canvas id="atTodayDonutChart"></canvas>
               </div>
               <div class="at-summary-strip">
                  <div class="at-mini-stat">
                     <span class="small text-secondary fw-semibold">Marked</span>
                     <span class="fw-bold">{{ number_format($todayMarkedCount) }}</span>
                  </div>
                  <div class="at-mini-stat">
                     <span class="small text-secondary fw-semibold">Pending</span>
                     <span class="fw-bold">{{ number_format($todayUnmarkedCount) }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-lg-7">
         <div class="at-chart-card">
            <div class="at-panel-header">
               <h2 class="at-panel-title">
                  <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Attendance Status Overview
               </h2>
               <a href="{{ route('at.report.monthly') }}" class="small fw-semibold text-primary text-decoration-none">Monthly Sheet ›</a>
            </div>
            <div class="at-chart-body">
               <div class="at-chart-wrap">
                  <canvas id="atStatusBarChart"></canvas>
               </div>
               <div class="at-summary-strip">
                  <div class="at-mini-stat">
                     <span class="small text-secondary fw-semibold">Present</span>
                     <span class="fw-bold text-success">{{ number_format($todayPresentCount) }}</span>
                  </div>
                  <div class="at-mini-stat">
                     <span class="small text-secondary fw-semibold">Absent</span>
                     <span class="fw-bold text-danger">{{ number_format($todayAbsentCount) }}</span>
                  </div>
                  <div class="at-mini-stat">
                     <span class="small text-secondary fw-semibold">Work Units</span>
                     <span class="fw-bold">{{ number_format($todayDayUnits, 1) }}</span>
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
      const presentCount = Number("{{ $todayPresentCount }}");
      const absentCount = Number("{{ $todayAbsentCount }}");
      const pendingCount = Number("{{ $todayUnmarkedCount }}");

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

      const donutCtx = document.getElementById('atTodayDonutChart');
      if (donutCtx) {
         donutChart = new Chart(donutCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
               labels: ['Present', 'Absent', 'Pending'],
               datasets: [{
                  data: [presentCount, absentCount, pendingCount],
                  backgroundColor: ['#16a34a', '#dc2626', '#d97706'],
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
                           size: 11,
                           weight: '600',
                           family: 'inherit'
                        }
                     }
                  }
               }
            }
         });
      }

      const barCtx = document.getElementById('atStatusBarChart');
      if (barCtx) {
         barChart = new Chart(barCtx.getContext('2d'), {
            type: 'bar',
            data: {
               labels: ['Present', 'Absent', 'Pending'],
               datasets: [{
                  label: 'Workers',
                  data: [presentCount, absentCount, pendingCount],
                  backgroundColor: ['#16a34a', '#dc2626', '#d97706'],
                  borderRadius: 8,
                  maxBarThickness: 54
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