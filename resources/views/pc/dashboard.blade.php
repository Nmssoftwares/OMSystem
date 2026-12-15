@extends('pc.layouts.app')

@section('styles')
<style>
   .pc-metrics-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 14px;
   }

   .pc-metric-card {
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

   .pc-metric-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
   }

   .pc-metric-card[data-accent="blue"] {
      border-left-color: #0284c7;
   }

   .pc-metric-card[data-accent="navy"] {
      border-left-color: #1d3557;
   }

   .pc-metric-card[data-accent="green"] {
      border-left-color: #16a34a;
   }

   .pc-metric-card[data-accent="red"] {
      border-left-color: #dc2626;
   }

   .pc-metric-icon {
      width: 44px;
      height: 44px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      flex-shrink: 0;
   }

   .pc-metric-val {
      font-size: 1.35rem;
      font-weight: 800;
      color: #0f172a;
      line-height: 1.15;
      font-variant-numeric: tabular-nums;
      white-space: nowrap;
   }

   .pc-metric-lbl {
      font-size: 0.76rem;
      font-weight: 600;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      margin-bottom: 2px;
   }

   .pc-chart-card {
      background: #ffffff;
      border-radius: 14px;
      border: 1px solid rgba(15, 23, 42, 0.08);
      box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
      overflow: hidden;
      height: 100%;
   }

   .pc-panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px;
      padding: 14px 20px;
      border-bottom: 1px solid #f1f5f9;
   }

   .pc-panel-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: #0f172a;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 8px;
   }

   .pc-chart-body {
      padding: 18px 20px;
   }

   .pc-chart-wrap {
      position: relative;
      height: 225px;
      display: flex;
      justify-content: center;
      align-items: center;
   }

   .pc-summary-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
      gap: 10px;
      margin-top: 14px;
      padding-top: 12px;
      border-top: 1px solid #f1f5f9;
   }

   .pc-mini-stat {
      padding: 10px 12px;
      border-radius: 10px;
      background: #f8fafc;
      border: 1px solid #f1f5f9;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
   }

   .pc-table thead th {
      padding: 10px 14px;
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      color: #64748b;
      font-size: 0.69rem;
      font-weight: 700;
      letter-spacing: 0.35px;
      text-transform: uppercase;
      white-space: nowrap;
   }

   .pc-table tbody td {
      padding: 10px 14px;
      border-bottom: 1px solid #f1f5f9;
      font-size: 0.83rem;
   }

   .pc-table tbody tr:last-child td {
      border-bottom: 0;
   }

   .pc-empty-state {
      padding: 24px 14px !important;
      text-align: center;
      color: #64748b;
   }

   .pc-empty-icon {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: #edf4ff;
      color: #1d3557;
      font-size: 19px;
   }

   [data-theme="dark"] .pc-metric-card,
   [data-theme="dark"] .pc-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .pc-metric-val,
   [data-theme="dark"] .pc-panel-title,
   [data-theme="dark"] .pc-table .text-dark {
      color: #f8fafc !important;
   }

   [data-theme="dark"] .pc-metric-lbl,
   [data-theme="dark"] .pc-empty-state {
      color: #94a3b8;
   }

   [data-theme="dark"] .pc-panel-header,
   [data-theme="dark"] .pc-summary-strip {
      border-color: rgba(255, 255, 255, 0.1);
   }

   [data-theme="dark"] .pc-mini-stat {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.1);
   }

   [data-theme="dark"] .pc-table thead th {
      background: rgba(255, 255, 255, 0.04);
      border-color: rgba(255, 255, 255, 0.12);
      color: #cbd5e1;
   }

   [data-theme="dark"] .pc-table tbody td {
      border-color: rgba(255, 255, 255, 0.08);
      color: #e2e8f0;
   }

   [data-theme="dark"] .pc-empty-icon {
      background: rgba(96, 165, 250, 0.14);
      color: #93c5fd;
   }
</style>
@endsection

@section('content')
@php
$totalDisbursed = (float) ($totalAmount ?? $totalDisbursed ?? 0);
$cashInHandBalance = (float) ($cashInHandBalance ?? 0);
$deductibleAmount = (float) ($deductibleAmount ?? 0);
$nonDeductibleAmount = (float) ($nonDeductibleAmount ?? max(0, $totalDisbursed - $deductibleAmount));
$cashDisbursedAmount = (float) ($cashDisbursedAmount ?? 0);
$bankDisbursedAmount = (float) ($bankDisbursedAmount ?? 0);
@endphp

<section class="section">
   <!-- Top Metric Cards (4-Column Balanced Grid) -->
   <div class="pc-metrics-grid mb-3">
      <div class="pc-metric-card" data-accent="navy">
         <div>
            <div class="pc-metric-lbl">Total Disbursed</div>
            <div class="pc-metric-val">₹ {{ number_format($totalDisbursed, 2) }}</div>
         </div>
         <div class="pc-metric-icon" style="background: #e0e7ff; color: #1d3557;">
            <i class="bi bi-wallet2" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pc-metric-card" data-accent="green">
         <div>
            <div class="pc-metric-lbl">Cash on Hand</div>
            <div class="pc-metric-val text-success">₹ {{ number_format($cashInHandBalance, 2) }}</div>
         </div>
         <div class="pc-metric-icon" style="background: #dcfce7; color: #16a34a;">
            <i class="bi bi-cash-stack" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pc-metric-card" data-accent="red">
         <div>
            <div class="pc-metric-lbl">Salary Deductible</div>
            <div class="pc-metric-val text-danger">₹ {{ number_format($deductibleAmount, 2) }}</div>
         </div>
         <div class="pc-metric-icon" style="background: #fee2e2; color: #dc2626;">
            <i class="bi bi-person-vcard" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pc-metric-card" data-accent="blue">
         <div>
            <div class="pc-metric-lbl">Non-Deductible</div>
            <div class="pc-metric-val">₹ {{ number_format($nonDeductibleAmount, 2) }}</div>
         </div>
         <div class="pc-metric-icon" style="background: #e0f2fe; color: #0284c7;">
            <i class="bi bi-receipt" aria-hidden="true"></i>
         </div>
      </div>
   </div>

   <!-- Analytics Charts Row -->
   <div class="row g-3 mb-3">
      <div class="col-lg-5">
         <div class="pc-chart-card">
            <div class="pc-panel-header">
               <h2 class="pc-panel-title">
                  <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Deduction Split
               </h2>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  Total: ₹ {{ number_format($totalDisbursed, 2) }}
               </span>
            </div>
            <div class="pc-chart-body">
               <div class="pc-chart-wrap">
                  <canvas id="pcDeductionDonutChart"></canvas>
               </div>
               <div class="pc-summary-strip">
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Deductible</span>
                     <span class="fw-bold text-danger">₹ {{ number_format($deductibleAmount, 2) }}</span>
                  </div>
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Non-Deductible</span>
                     <span class="fw-bold">₹ {{ number_format($nonDeductibleAmount, 2) }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-lg-7">
         <div class="pc-chart-card">
            <div class="pc-panel-header">
               <h2 class="pc-panel-title">
                  <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Disbursement Overview
               </h2>
               <a href="{{ route('pc.transactions.index') }}" class="small fw-semibold text-primary text-decoration-none">Transactions &rsaquo;</a>
            </div>
            <div class="pc-chart-body">
               <div class="pc-chart-wrap">
                  <canvas id="pcDisbursementBarChart"></canvas>
               </div>
               <div class="pc-summary-strip">
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Cash Paid</span>
                     <span class="fw-bold text-success">₹ {{ number_format($cashDisbursedAmount, 2) }}</span>
                  </div>
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Bank Paid</span>
                     <span class="fw-bold text-primary">₹ {{ number_format($bankDisbursedAmount, 2) }}</span>
                  </div>
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Cash on Hand</span>
                     <span class="fw-bold text-success">₹ {{ number_format($cashInHandBalance, 2) }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>

   <!-- Recent Entries Table Card -->
   <div class="pc-chart-card">
      <div class="pc-panel-header">
         <h2 class="pc-panel-title">
            <i class="bi bi-clock-history text-primary" aria-hidden="true"></i>Recent Petty Cash Entries
         </h2>
         <a href="{{ route('pc.transactions.create') }}" class="btn btn-sm fw-semibold" style="background-color: #334e68; color: #fff; border: none;">
            <i class="bi bi-plus-circle me-1" aria-hidden="true"></i>Add Entry
         </a>
      </div>

      <div class="table-responsive">
         <table class="table table-hover align-middle mb-0 pc-table">
            <thead>
               <tr>
                  <th>Worker</th>
                  <th>Type</th>
                  <th>Paid From</th>
                  <th>Date</th>
                  <th class="text-end">Amount</th>
               </tr>
            </thead>
            <tbody>
               @forelse($recentTransactions ?? [] as $tx)
               <tr>
                  <td class="fw-semibold text-dark">
                     {{ $tx->user ? trim($tx->user->first_name . ' ' . ($tx->user->last_name ?? '')) : 'General Expense' }}
                  </td>
                  <td>
                     @if($tx->transactionType)
                     <span class="badge {{ $tx->transactionType->is_deduct_from_salary ? 'bg-danger-subtle text-danger border' : 'bg-primary-subtle text-primary border' }}">
                        {{ $tx->transactionType->type_name }}
                     </span>
                     @else
                     <span class="badge bg-light text-dark border">Labour Expense</span>
                     @endif
                  </td>
                  <td>
                     @if($tx->payment_mode === 'bank' && $tx->bankAccount)
                     <span class="fw-medium text-dark">{{ $tx->bankAccount->bank_name }}</span>
                     <small class="text-muted">({{ $tx->bankAccount->account_number }})</small>
                     @else
                     <span class="badge bg-light text-dark border">Cash</span>
                     @endif
                  </td>
                  <td>{{ $tx->transaction_date ? \Carbon\Carbon::parse($tx->transaction_date)->format('d-M-Y') : '-' }}</td>
                  <td class="text-end fw-bold text-success">₹ {{ number_format((float) ($tx->amount ?? 0), 2) }}</td>
               </tr>
               @empty
               <tr>
                  <td colspan="5" class="pc-empty-state">
                     <span class="pc-empty-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                     <div class="mt-2 fw-semibold">No recent petty cash entries found.</div>
                  </td>
               </tr>
               @endforelse
            </tbody>
         </table>
      </div>
   </div>
</section>

<a href="{{ route('pc.transactions.create') }}" title="Add Entry" aria-label="Add Entry" class="floating-action-btn">
   <i class="bi bi-plus-lg" aria-hidden="true"></i>
</a>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   (function() {
      const initPcCharts = function() {
         const deductibleAmount = Number(@json($deductibleAmount));
         const nonDeductibleAmount = Number(@json($nonDeductibleAmount));
         const cashDisbursedAmount = Number(@json($cashDisbursedAmount));
         const bankDisbursedAmount = Number(@json($bankDisbursedAmount));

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

         const donutCtx = document.getElementById('pcDeductionDonutChart');
         if (donutCtx && typeof Chart !== 'undefined') {
            const hasSplitData = (deductibleAmount + nonDeductibleAmount) > 0;
            donutChart = new Chart(donutCtx.getContext('2d'), {
               type: 'doughnut',
               data: {
                  labels: hasSplitData ? ['Salary Deductible', 'Non-Deductible'] : ['No Entries Yet'],
                  datasets: [{
                     data: hasSplitData ? [deductibleAmount, nonDeductibleAmount] : [1],
                     backgroundColor: hasSplitData ? ['#dc2626', '#0284c7'] : ['#e2e8f0'],
                     hoverOffset: hasSplitData ? 6 : 0,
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

         const barCtx = document.getElementById('pcDisbursementBarChart');
         if (barCtx && typeof Chart !== 'undefined') {
            barChart = new Chart(barCtx.getContext('2d'), {
               type: 'bar',
               data: {
                  labels: ['Cash Paid', 'Bank Paid', 'Cash on Hand'],
                  datasets: [{
                     label: 'Amount (₹)',
                     data: [cashDisbursedAmount, bankDisbursedAmount, Number(@json($cashInHandBalance))],
                     backgroundColor: ['#16a34a', '#0284c7', '#1d3557'],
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
      };

      if (document.readyState === 'loading') {
         document.addEventListener('DOMContentLoaded', initPcCharts);
      } else {
         initPcCharts();
      }
   })();
</script>
@endsection