@extends('shared.layouts.app')

@section('styles')
<style>
   .cs-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 14px;
   }

   .cs-metric-card {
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
      transition: transform 0.16s ease, box-shadow 0.16s ease;
   }

   .cs-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .cs-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .cs-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .cs-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .cs-metric-card[data-accent="red"] {
      border-left-color: #dc2626;
   }

   .cs-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .cs-metric-val {
      font-size: 1.55rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
   }

   .cs-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .cs-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      padding: 18px 20px;
      height: 100%;
   }

   .cs-chart-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 14px;
      padding-bottom: 10px;
      border-bottom: 1px solid #f1f5f9;
   }

   .cs-chart-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .cs-chart-wrap {
      position: relative;
      height: 265px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   /* Dark Mode Support */
   [data-theme="dark"] .cs-metric-card,
   [data-theme="dark"] .cs-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .cs-metric-val,
   [data-theme="dark"] .cs-chart-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .cs-chart-header {
      border-bottom-color: rgba(255, 255, 255, 0.1);
   }
</style>
@endsection

@section('content')
@php
$totalCategories = (int) ($summary['categories']['Total'] ?? 0);
$totalUnits = (int) ($summary['units']['Total'] ?? 0);
$activeItems = (int) ($summary['categories']['Active'] ?? 0) + (int) ($summary['units']['Active'] ?? 0);
$inactiveItems = (int) ($summary['categories']['Inactive'] ?? 0) + (int) ($summary['units']['Inactive'] ?? 0);
$grandTotal = $totalCategories + $totalUnits;
@endphp

<!-- TOP METRIC CARDS (4-COLUMN BALANCED GRID) -->
<div class="cs-metrics-grid mb-3">
   <a href="{{ route('cs.categories.index') }}" class="cs-metric-card" data-accent="green">
      <div>
         <div class="cs-metric-lbl">Total Categories</div>
         <div class="cs-metric-val">{{ $totalCategories }}</div>
      </div>
      <div class="cs-metric-icon" style="background: #dcfce7; color: #16a34a;">
         <i class="bi bi-tags-fill"></i>
      </div>
   </a>

   <a href="{{ route('cs.units.index') }}" class="cs-metric-card" data-accent="blue">
      <div>
         <div class="cs-metric-lbl">Total Units</div>
         <div class="cs-metric-val">{{ $totalUnits }}</div>
      </div>
      <div class="cs-metric-icon" style="background: #e0f2fe; color: #0284c7;">
         <i class="bi bi-rulers"></i>
      </div>
   </a>

   <div class="cs-metric-card" data-accent="navy">
      <div>
         <div class="cs-metric-lbl">Active Items</div>
         <div class="cs-metric-val">{{ $activeItems }}</div>
      </div>
      <div class="cs-metric-icon" style="background: #e0e7ff; color: #1d3557;">
         <i class="bi bi-check-circle-fill"></i>
      </div>
   </div>

   <div class="cs-metric-card" data-accent="red">
      <div>
         <div class="cs-metric-lbl">Inactive Items</div>
         <div class="cs-metric-val">{{ $inactiveItems }}</div>
      </div>
      <div class="cs-metric-icon" style="background: #fee2e2; color: #dc2626;">
         <i class="bi bi-x-circle-fill"></i>
      </div>
   </div>
</div>

<!-- ANALYTICS CHARTS SECTION -->
<div class="row g-3 mb-4">
   <!-- Chart 1: Categories vs Units Donut Chart -->
   <div class="col-lg-6">
      <div class="cs-chart-card">
         <div class="cs-chart-header">
            <h5 class="cs-chart-title">
               <i class="bi bi-pie-chart-fill text-primary"></i>Categories vs Units Breakdown
            </h5>
            <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
               Total: {{ $grandTotal }}
            </span>
         </div>
         <div class="cs-chart-wrap">
            <canvas id="csDistributionChart"></canvas>
         </div>
      </div>
   </div>

   <!-- Chart 2: Settings Status Bar Chart -->
   <div class="col-lg-6">
      <div class="cs-chart-card">
         <div class="cs-chart-header">
            <h5 class="cs-chart-title">
               <i class="bi bi-bar-chart-fill text-primary"></i>Settings Status Overview
            </h5>
            <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
               {{ $activeItems }} Active / {{ $inactiveItems }} Inactive
            </span>
         </div>
         <div class="cs-chart-wrap">
            <canvas id="csStatusOverviewChart"></canvas>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   document.addEventListener('DOMContentLoaded', function() {
      const totalCategories = Number("{{ $totalCategories }}");
      const totalUnits = Number("{{ $totalUnits }}");
      const activeItems = Number("{{ $activeItems }}");
      const inactiveItems = Number("{{ $inactiveItems }}");

      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      const textColor = isDark ? '#cbd5e1' : '#475569';
      const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)';
      const borderColor = isDark ? '#1e293b' : '#ffffff';

      // 1. Categories vs Units Donut Chart
      const ctxDist = document.getElementById('csDistributionChart').getContext('2d');
      new Chart(ctxDist, {
         type: 'doughnut',
         data: {
            labels: ['Categories', 'Units'],
            datasets: [{
               data: [totalCategories, totalUnits],
               backgroundColor: ['#16a34a', '#0284c7'],
               hoverOffset: 6,
               borderWidth: 3,
               borderColor: borderColor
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
                     color: textColor,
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

      // 2. Settings Status Bar Chart
      const ctxStatus = document.getElementById('csStatusOverviewChart').getContext('2d');
      new Chart(ctxStatus, {
         type: 'bar',
         data: {
            labels: ['Active Items', 'Inactive Items'],
            datasets: [{
               label: 'Items',
               data: [activeItems, inactiveItems],
               backgroundColor: ['#1d3557', '#94a3b8'],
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
                     color: gridColor
                  },
                  ticks: {
                     color: textColor,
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
                     color: textColor,
                     font: {
                        size: 12,
                        weight: '600'
                     }
                  }
               }
            }
         }
      });
   });
</script>
@endsection