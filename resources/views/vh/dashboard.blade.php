@extends('vh.layouts.app')

@section('styles')
<style>
   .vh-slim-bar {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      padding: 12px 16px;
   }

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
      transition: transform 0.16s ease, box-shadow 0.16s ease;
   }

   .vh-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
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
      height: 265px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   [data-theme="dark"] .vh-slim-bar,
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
$fuelCost = (float) ($monthlyFuelCost ?? 0);
$expenseCost = (float) ($monthlyExpenseCost ?? 0);
@endphp

<!-- TOP METRIC CARDS (4-COLUMN BALANCED GRID) -->
<div class="vh-metrics-grid mb-3">
   <div class="vh-metric-card" data-accent="navy">
      <div>
         <div class="vh-metric-lbl">Active Vehicles</div>
         <div class="vh-metric-val">{{ $active }} <span class="fs-6 fw-semibold text-secondary">/ {{ $total }}</span></div>
         <small class="text-secondary">{{ $owned }} Owned &bull; {{ $rented }} Rented</small>
      </div>
      <div class="vh-metric-icon" style="background: #e0e7ff; color: #1d3557;">
         <i class="bi bi-truck" aria-hidden="true"></i>
      </div>
   </div>

   <div class="vh-metric-card" data-accent="blue">
      <div>
         <div class="vh-metric-lbl">Monthly Fuel Spend</div>
         <div class="vh-metric-val">&#8377;{{ number_format($fuelCost, 0) }}</div>
         <small class="text-secondary">{{ $monthLabel ?? now()->format('F Y') }}</small>
      </div>
      <div class="vh-metric-icon" style="background: #e0f2fe; color: #0284c7;">
         <i class="bi bi-fuel-pump-fill" aria-hidden="true"></i>
      </div>
   </div>

   <div class="vh-metric-card" data-accent="green">
      <div>
         <div class="vh-metric-lbl">Service &amp; Expenses</div>
         <div class="vh-metric-val text-success">&#8377;{{ number_format($expenseCost, 0) }}</div>
         <small class="text-secondary">Meter: {{ $kmCount }} KM &bull; {{ $hrsCount }} HRS</small>
      </div>
      <div class="vh-metric-icon" style="background: #dcfce7; color: #16a34a;">
         <i class="bi bi-wrench-adjustable" aria-hidden="true"></i>
      </div>
   </div>

   <div class="vh-metric-card" data-accent="amber">
      <div>
         <div class="vh-metric-lbl">Doc Renewals (30d)</div>
         <div class="vh-metric-val {{ $alerts > 0 ? 'text-warning' : '' }}">{{ $alerts }}</div>
         <small class="text-secondary">Insurance, Fitness &amp; PUC</small>
      </div>
      <div class="vh-metric-icon" style="background: #fef3c7; color: #d97706;">
         <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
      </div>
   </div>
</div>

<!-- ANALYTICS CHARTS SECTION -->
<div class="row g-3 mb-4">
   <!-- Chart 1: Ownership Breakdown Donut Chart -->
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

   <!-- Chart 2: Monthly Fuel vs Maintenance Bar Chart -->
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