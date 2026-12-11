@extends('am.layouts.app')

@section('styles')
<style>
   .am-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
   }

   .am-metric-card {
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

   .am-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .am-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .am-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .am-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .am-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .am-metric-card[data-accent="red"] {
      border-left-color: #dc2626;
   }

   .am-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .am-metric-val {
      font-size: 1.45rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
   }

   .am-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .am-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      overflow: hidden;
      height: 100%;
   }

   .am-panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      padding: 14px 20px;
      border-bottom: 1px solid #f1f5f9;
   }

   .am-panel-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .am-chart-body {
      padding: 18px 20px;
   }

   .am-chart-wrap {
      position: relative;
      height: 220px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   .am-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(175px, 1fr));
      gap: 10px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #f1f5f9;
   }

   .am-mini-stat {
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
   [data-theme="dark"] .am-metric-card,
   [data-theme="dark"] .am-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .am-metric-val,
   [data-theme="dark"] .am-panel-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .am-panel-header,
   [data-theme="dark"] .am-summary-strip {
      border-color: rgba(255, 255, 255, 0.1);
   }

   [data-theme="dark"] .am-mini-stat {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.1);
   }
</style>
@endsection

@section('content')
@php
$totalAssetTypes = (int) ($totalAssetTypes ?? 0);
$totalUnits = (int) ($totalUnits ?? 0);
$availableUnits = (int) ($availableUnits ?? 0);
$issuedInHandUnits = (int) ($issuedInHandUnits ?? 0);
$activeHoldersCount = (int) ($activeHoldersCount ?? 0);
$repairCount = (int) ($repairCount ?? 0);
$attentionCount = (int) ($attentionCount ?? 0);
$scrappedCount = (int) ($scrappedCount ?? 0);
$totalPurchaseSpend = (float) ($totalPurchaseSpend ?? 0);
$totalRepairSpend = (float) ($totalRepairSpend ?? 0);
$totalVendorDue = (float) ($totalVendorDue ?? 0);
@endphp

<section class="section">
   <!-- Top Statistics Cards (4-Column Grid) -->
   <div class="am-metrics-grid mb-3">
      <div class="am-metric-card" data-accent="blue">
         <div>
            <div class="am-metric-lbl">Total Assets &amp; Units</div>
            <div class="am-metric-val">{{ number_format($totalUnits) }} <span class="fs-6 fw-semibold text-secondary">units</span></div>
            <small class="text-secondary">{{ number_format($totalAssetTypes) }} records &middot; {{ number_format($scrappedCount) }} scrapped</small>
         </div>
         <div class="am-metric-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-tools" aria-hidden="true"></i>
         </div>
      </div>

      <div class="am-metric-card" data-accent="green">
         <div>
            <div class="am-metric-lbl">Available in Store</div>
            <div class="am-metric-val text-success">{{ number_format($availableUnits) }}</div>
            <small class="text-success fw-semibold">Ready to issue</small>
         </div>
         <div class="am-metric-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="bi bi-box-seam-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="am-metric-card" data-accent="navy">
         <div>
            <div class="am-metric-lbl">Issued / In Hand</div>
            <div class="am-metric-val">{{ number_format($issuedInHandUnits) }}</div>
            <small class="text-secondary">With {{ number_format($activeHoldersCount) }} worker(s)</small>
         </div>
         <div class="am-metric-icon" style="background: #e0e7ff; color: #1d3557;">
            <i class="bi bi-person-badge-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="am-metric-card" data-accent="amber">
         <div>
            <div class="am-metric-lbl">Under Repair</div>
            <div class="am-metric-val">{{ number_format($repairCount) }}</div>
            <small class="text-secondary">At vendor &middot; {{ number_format($attentionCount) }} need attention</small>
         </div>
         <div class="am-metric-icon" style="background: #fef3c7; color: #d97706;">
            <i class="bi bi-wrench-adjustable-circle-fill" aria-hidden="true"></i>
         </div>
      </div>
   </div>

   <!-- Financial Summary Cards (3-Column Grid) -->
   <div class="am-metrics-grid mb-3">
      <div class="am-metric-card" data-accent="navy">
         <div>
            <div class="am-metric-lbl">Total Purchase Spend</div>
            <div class="am-metric-val">&#8377;{{ number_format($totalPurchaseSpend, 2) }}</div>
         </div>
         <div class="am-metric-icon" style="background: #e0e7ff; color: #1d3557;">
            <i class="bi bi-cart-check-fill" aria-hidden="true"></i>
         </div>
      </div>

      <div class="am-metric-card" data-accent="amber">
         <div>
            <div class="am-metric-lbl">Completed Repair Spend</div>
            <div class="am-metric-val">&#8377;{{ number_format($totalRepairSpend, 2) }}</div>
         </div>
         <div class="am-metric-icon" style="background: #fef3c7; color: #d97706;">
            <i class="bi bi-cash-stack" aria-hidden="true"></i>
         </div>
      </div>

      <div class="am-metric-card" data-accent="red">
         <div>
            <div class="am-metric-lbl">Total Vendor Due</div>
            <div class="am-metric-val text-danger">&#8377;{{ number_format($totalVendorDue, 2) }}</div>
            <a href="{{ route('am.vendors.index') }}" class="small fw-semibold text-danger text-decoration-none">View Vendors ›</a>
         </div>
         <div class="am-metric-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-exclamation-diamond-fill" aria-hidden="true"></i>
         </div>
      </div>
   </div>

   <!-- Analytics Charts Row -->
   <div class="row g-3 mb-4">
      <div class="col-lg-5">
         <div class="am-chart-card">
            <div class="am-panel-header">
               <h2 class="am-panel-title">
                  <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Stock Distribution
               </h2>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  Total: {{ number_format($totalUnits) }}
               </span>
            </div>
            <div class="am-chart-body">
               <div class="am-chart-wrap">
                  <canvas id="amStockDonutChart"></canvas>
               </div>
               <div class="am-summary-strip">
                  <div class="am-mini-stat">
                     <span class="small text-secondary fw-semibold">Need Attention</span>
                     <span class="fw-bold">{{ number_format($attentionCount) }}</span>
                  </div>
                  <div class="am-mini-stat">
                     <span class="small text-secondary fw-semibold">Scrapped Units</span>
                     <span class="fw-bold">{{ number_format($scrappedCount) }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-lg-7">
         <div class="am-chart-card">
            <div class="am-panel-header">
               <h2 class="am-panel-title">
                  <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Asset Units Overview
               </h2>
               <a href="{{ route('am.assets.index') }}" class="small fw-semibold text-primary text-decoration-none">Manage ›</a>
            </div>
            <div class="am-chart-body">
               <div class="am-chart-wrap">
                  <canvas id="amUnitsBarChart"></canvas>
               </div>
               <div class="am-summary-strip">
                  <div class="am-mini-stat">
                     <span class="small text-secondary fw-semibold">Asset Types</span>
                     <span class="fw-bold">{{ number_format($totalAssetTypes) }}</span>
                  </div>
                  <div class="am-mini-stat">
                     <span class="small text-secondary fw-semibold">Active Holders</span>
                     <span class="fw-bold">{{ number_format($activeHoldersCount) }}</span>
                  </div>
                  <div class="am-mini-stat">
                     <span class="small text-secondary fw-semibold">Under Repair</span>
                     <span class="fw-bold">{{ number_format($repairCount) }}</span>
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
      const availableUnits = Number("{{ $availableUnits }}");
      const issuedUnits = Number("{{ $issuedInHandUnits }}");
      const repairUnits = Number("{{ $repairCount }}");
      const attentionUnits = Number("{{ $attentionCount }}");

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

      const donutCtx = document.getElementById('amStockDonutChart');
      if (donutCtx) {
         donutChart = new Chart(donutCtx.getContext('2d'), {
            type: 'doughnut',
            data: {
               labels: ['Available', 'Issued / In Hand', 'Under Repair', 'Need Attention'],
               datasets: [{
                  data: [availableUnits, issuedUnits, repairUnits, attentionUnits],
                  backgroundColor: ['#16a34a', '#1d3557', '#d97706', '#dc2626'],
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
                        padding: 12,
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

      const barCtx = document.getElementById('amUnitsBarChart');
      if (barCtx) {
         barChart = new Chart(barCtx.getContext('2d'), {
            type: 'bar',
            data: {
               labels: ['Available', 'Issued / In Hand', 'Under Repair', 'Need Attention'],
               datasets: [{
                  label: 'Units',
                  data: [availableUnits, issuedUnits, repairUnits, attentionUnits],
                  backgroundColor: ['#16a34a', '#0284c7', '#d97706', '#dc2626'],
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