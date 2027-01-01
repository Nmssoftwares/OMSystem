@extends('shared.layouts.app')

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

   .pc-metric-card[data-accent="amber"] {
      border-left-color: #d97706;
   }

   .pc-metric-card[data-accent="teal"] {
      border-left-color: #0d9488;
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

   [data-theme="dark"] .pc-metric-card,
   [data-theme="dark"] .pc-chart-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }

   [data-theme="dark"] .pc-metric-val,
   [data-theme="dark"] .pc-panel-title {
      color: #f8fafc !important;
   }

   [data-theme="dark"] .pc-metric-lbl {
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
</style>
@endsection

@section('content')
@php
$totalDisbursed = (float) ($totalAmount ?? $totalDisbursed ?? 0);
$cashInHandBalance = (float) ($cashInHandBalance ?? 0);
$pendingDisbursedAmount = (float) ($pendingDisbursedAmount ?? 0);
$settledDisbursedAmount = (float) ($settledDisbursedAmount ?? 0);
$pendingCashAmount = (float) ($pendingCashAmount ?? 0);
$pendingBankAmount = (float) ($pendingBankAmount ?? 0);
$settledCashAmount = (float) ($settledCashAmount ?? 0);
$settledBankAmount = (float) ($settledBankAmount ?? 0);
$deductibleAmount = (float) ($deductibleAmount ?? 0);
$nonDeductibleAmount = (float) ($nonDeductibleAmount ?? max(0, $totalDisbursed - $deductibleAmount));
$cashDisbursedAmount = (float) ($cashDisbursedAmount ?? 0);
$bankDisbursedAmount = (float) ($bankDisbursedAmount ?? 0);
@endphp

<section class="section">
   <!-- Top Metric Cards -->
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

      <div class="pc-metric-card" data-accent="amber">
         <div>
            <div class="pc-metric-lbl">Pending (Unsettled)</div>
            <div class="pc-metric-val text-warning">₹ {{ number_format($pendingDisbursedAmount, 2) }}</div>
         </div>
         <div class="pc-metric-icon" style="background: #fef3c7; color: #d97706;">
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
         </div>
      </div>

      <div class="pc-metric-card" data-accent="teal">
         <div>
            <div class="pc-metric-lbl">Settled (Completed)</div>
            <div class="pc-metric-val" style="color: #0d9488;">₹ {{ number_format($settledDisbursedAmount, 2) }}</div>
         </div>
         <div class="pc-metric-icon" style="background: #ccfbf1; color: #0d9488;">
            <i class="bi bi-check2-circle" aria-hidden="true"></i>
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
   <div class="row g-3 mb-4">
      <div class="col-lg-5">
         <div class="pc-chart-card">
            <div class="pc-panel-header">
               <h2 class="pc-panel-title">
                  <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Settlement Split
               </h2>
               <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                  Total: ₹ {{ number_format($totalDisbursed, 2) }}
               </span>
            </div>
            <div class="pc-chart-body">
               <div class="pc-chart-wrap">
                  <canvas id="pcSettlementDonutChart"></canvas>
               </div>
               <div class="pc-summary-strip">
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Pending (0)</span>
                     <span class="fw-bold text-warning">₹ {{ number_format($pendingDisbursedAmount, 2) }}</span>
                  </div>
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Settled (1)</span>
                     <span class="fw-bold" style="color: #0d9488;">₹ {{ number_format($settledDisbursedAmount, 2) }}</span>
                  </div>
               </div>
            </div>
         </div>
      </div>

      <div class="col-lg-7">
         <div class="pc-chart-card">
            <div class="pc-panel-header">
               <h2 class="pc-panel-title">
                  <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Pending vs Settled Overview
               </h2>
               <a href="{{ route('pc.transactions.index') }}" class="small fw-semibold text-primary text-decoration-none">Transactions &rsaquo;</a>
            </div>
            <div class="pc-chart-body">
               <div class="pc-chart-wrap">
                  <canvas id="pcSettlementBarChart"></canvas>
               </div>
               <div class="pc-summary-strip">
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Pending Cash / Bank</span>
                     <span class="fw-bold text-warning">₹ {{ number_format($pendingCashAmount, 0) }} / ₹ {{ number_format($pendingBankAmount, 0) }}</span>
                  </div>
                  <div class="pc-mini-stat">
                     <span class="small text-secondary fw-semibold">Settled Cash / Bank</span>
                     <span class="fw-bold" style="color: #0d9488;">₹ {{ number_format($settledCashAmount, 0) }} / ₹ {{ number_format($settledBankAmount, 0) }}</span>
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
</section>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
   (function() {
      const initPcCharts = function() {
         const pendingAmount = Number(@json($pendingDisbursedAmount));
         const settledAmount = Number(@json($settledDisbursedAmount));
         const pendingCash = Number(@json($pendingCashAmount));
         const pendingBank = Number(@json($pendingBankAmount));
         const settledCash = Number(@json($settledCashAmount));
         const settledBank = Number(@json($settledBankAmount));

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

         const donutCtx = document.getElementById('pcSettlementDonutChart');
         if (donutCtx && typeof Chart !== 'undefined') {
            const hasSplitData = (pendingAmount + settledAmount) > 0;
            donutChart = new Chart(donutCtx.getContext('2d'), {
               type: 'doughnut',
               data: {
                  labels: hasSplitData ? ['Pending (Settled = 0)', 'Settled (Settled = 1)'] : ['No Entries Yet'],
                  datasets: [{
                     data: hasSplitData ? [pendingAmount, settledAmount] : [1],
                     backgroundColor: hasSplitData ? ['#d97706', '#0d9488'] : ['#e2e8f0'],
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

         const barCtx = document.getElementById('pcSettlementBarChart');
         if (barCtx && typeof Chart !== 'undefined') {
            barChart = new Chart(barCtx.getContext('2d'), {
               type: 'bar',
               data: {
                  labels: ['Pending Cash', 'Pending Bank', 'Settled Cash', 'Settled Bank'],
                  datasets: [{
                     label: 'Amount (₹)',
                     data: [pendingCash, pendingBank, settledCash, settledBank],
                     backgroundColor: ['#f59e0b', '#0284c7', '#0d9488', '#1d3557'],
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
      };

      if (document.readyState === 'loading') {
         document.addEventListener('DOMContentLoaded', initPcCharts);
      } else {
         initPcCharts();
      }
   })();
</script>
@endsection