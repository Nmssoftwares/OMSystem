@extends('um.layouts.app')

@section('styles')
<style>
   .um-slim-bar {
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      padding: 12px 16px;
   }

   .um-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      gap: 14px;
   }

   .um-metric-card {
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

   .um-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .um-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .um-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .um-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .um-metric-card[data-accent="red"] {
      border-left-color: #dc2626;
   }

   .um-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .um-metric-val {
      font-size: 1.55rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
   }

   .um-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .um-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      padding: 18px 20px;
      height: 100%;
   }

   .um-chart-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 14px;
      padding-bottom: 10px;
      border-bottom: 1px solid #f1f5f9;
   }

   .um-chart-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .um-chart-wrap {
      position: relative;
      height: 265px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   /* Dark Mode Support */
   [data-theme="dark"] .um-slim-bar,
   [data-theme="dark"] .um-metric-card,
   [data-theme="dark"] .um-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .um-metric-val,
   [data-theme="dark"] .um-chart-title {
      color: #f8fafc;
   }

   [data-theme="dark"] .um-chart-header {
      border-bottom-color: rgba(255, 255, 255, 0.1);
   }
</style>
@endsection

@section('content')
@php
$admins = (int) ($totalAdmins ?? 0);
$users = (int) ($totalUsers ?? 0);
$active = (int) ($activeUsersCount ?? 0);
$inactive = (int) ($inactiveUsersCount ?? 0);
$totalAccounts = $active + $inactive;
$activePercent = $totalAccounts > 0 ? round(($active / $totalAccounts) * 100) : 0;
@endphp

<!-- COMPACT HEADER BAR -->
<div class="um-slim-bar shadow-sm mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
   <div class="d-flex align-items-center gap-2">
      <h5 class="fw-bold text-dark mb-0" style="font-size: 1.05rem;">
         <i class="bi bi-people-fill text-primary me-1"></i>User Management Overview
      </h5>
   </div>
   <div class="d-flex align-items-center gap-2">
      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2" style="font-size: 0.74rem; font-weight: 700;">
         <i class="bi bi-activity me-1"></i>Active Rate: {{ $activePercent }}%
      </span>
   </div>
</div>

<!-- TOP METRIC CARDS (4-COLUMN BALANCED GRID) -->
<div class="um-metrics-grid mb-3">
   <div class="um-metric-card" data-accent="green">
      <div>
         <div class="um-metric-lbl">Company Admins</div>
         <div class="um-metric-val">{{ $admins }}</div>
      </div>
      <div class="um-metric-icon" style="background: #dcfce7; color: #16a34a;">
         <i class="bi bi-person-badge-fill"></i>
      </div>
   </div>

   <div class="um-metric-card" data-accent="blue">
      <div>
         <div class="um-metric-lbl">Total Users</div>
         <div class="um-metric-val">{{ $users }}</div>
      </div>
      <div class="um-metric-icon" style="background: #e0f2fe; color: #0284c7;">
         <i class="bi bi-people-fill"></i>
      </div>
   </div>

   <div class="um-metric-card" data-accent="navy">
      <div>
         <div class="um-metric-lbl">Active Accounts</div>
         <div class="um-metric-val">{{ $active }}</div>
      </div>
      <div class="um-metric-icon" style="background: #e0e7ff; color: #1d3557;">
         <i class="bi bi-person-check-fill"></i>
      </div>
   </div>

   <div class="um-metric-card" data-accent="red">
      <div>
         <div class="um-metric-lbl">Inactive Accounts</div>
         <div class="um-metric-val">{{ $inactive }}</div>
      </div>
      <div class="um-metric-icon" style="background: #fee2e2; color: #dc2626;">
         <i class="bi bi-person-x-fill"></i>
      </div>
   </div>
</div>

<!-- ANALYTICS CHARTS SECTION -->
<div class="row g-3 mb-4">
   <!-- Chart 1: Role Distribution Donut Chart -->
   <div class="col-lg-6">
      <div class="um-chart-card">
         <div class="um-chart-header">
            <h5 class="um-chart-title">
               <i class="bi bi-pie-chart-fill text-primary"></i>User Role Breakdown
            </h5>
            <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
               Total: {{ $admins + $users }}
            </span>
         </div>
         <div class="um-chart-wrap">
            <canvas id="roleDistributionChart"></canvas>
         </div>
      </div>
   </div>

   <!-- Chart 2: Account Status Bar Chart -->
   <div class="col-lg-6">
      <div class="um-chart-card">
         <div class="um-chart-header">
            <h5 class="um-chart-title">
               <i class="bi bi-bar-chart-fill text-primary"></i>Account Status Overview
            </h5>
            <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
               {{ $active }} Active / {{ $inactive }} Inactive
            </span>
         </div>
         <div class="um-chart-wrap">
            <canvas id="statusOverviewChart"></canvas>
         </div>
      </div>
   </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   document.addEventListener('DOMContentLoaded', function() {
      const totalAdmins = Number("{{ $totalAdmins ?? 0 }}");
      const totalUsers = Number("{{ $totalUsers ?? 0 }}");
      const activeUsersCount = Number("{{ $activeUsersCount ?? 0 }}");
      const inactiveUsersCount = Number("{{ $inactiveUsersCount ?? 0 }}");

      const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
      const textColor = isDark ? '#cbd5e1' : '#475569';
      const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(15, 23, 42, 0.06)';
      const borderColor = isDark ? '#1e293b' : '#ffffff';

      // 1. Role Distribution Donut Chart
      const ctxRole = document.getElementById('roleDistributionChart').getContext('2d');
      new Chart(ctxRole, {
         type: 'doughnut',
         data: {
            labels: ['Company Admins', 'Users'],
            datasets: [{
               data: [totalAdmins, totalUsers],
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

      // 2. Account Status Bar Chart
      const ctxStatus = document.getElementById('statusOverviewChart').getContext('2d');
      new Chart(ctxStatus, {
         type: 'bar',
         data: {
            labels: ['Active Accounts', 'Inactive Accounts'],
            datasets: [{
               label: 'Accounts',
               data: [activeUsersCount, inactiveUsersCount],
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