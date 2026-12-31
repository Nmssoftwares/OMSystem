@extends('shared.layouts.app')

@section('styles')
<style>
    .ba-metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 14px;
    }

    .ba-metric-card {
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

    .ba-metric-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
    }

    .ba-metric-card[data-accent="blue"] {
        border-left-color: #0284c7;
    }

    .ba-metric-card[data-accent="navy"] {
        border-left-color: #1d3557;
    }

    .ba-metric-card[data-accent="green"] {
        border-left-color: #16a34a;
    }

    .ba-metric-card[data-accent="red"] {
        border-left-color: #dc2626;
    }

    .ba-metric-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
    }

    .ba-metric-val {
        font-size: 1.4rem;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
        font-variant-numeric: tabular-nums;
    }

    .ba-metric-lbl {
        font-size: 0.76rem;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 2px;
    }

    .ba-chart-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid rgba(15, 23, 42, 0.08);
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        overflow: hidden;
        height: 100%;
    }

    .ba-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px 20px;
        border-bottom: 1px solid #f1f5f9;
    }

    .ba-panel-title {
        font-size: 0.92rem;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ba-chart-body {
        padding: 18px 20px;
    }

    .ba-chart-wrap {
        position: relative;
        height: 225px;
        display: flex;
        justify-content: center;
        align-items: center;
    }

    .ba-summary-strip {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin-top: 14px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
    }

    .ba-mini-stat {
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
    [data-theme="dark"] .ba-metric-card,
    [data-theme="dark"] .ba-chart-card {
        background: var(--bs-body-bg) !important;
        border-color: rgba(255, 255, 255, 0.14);
    }

    [data-theme="dark"] .ba-metric-val,
    [data-theme="dark"] .ba-panel-title {
        color: #f8fafc;
    }

    [data-theme="dark"] .ba-panel-header,
    [data-theme="dark"] .ba-summary-strip {
        border-color: rgba(255, 255, 255, 0.1);
    }

    [data-theme="dark"] .ba-mini-stat {
        background: rgba(255, 255, 255, 0.04);
        border-color: rgba(255, 255, 255, 0.1);
    }
</style>
@endsection

@section('content')
@php
$totalAccounts = (int) ($totalAccounts ?? 0);
$activeAccounts = (int) ($activeAccounts ?? 0);
$inactiveAccounts = (int) ($inactiveAccounts ?? max(0, $totalAccounts - $activeAccounts));
$totalBalance = (float) ($totalBalance ?? 0);
$totalCredit = (float) ($totalCredit ?? 0);
$totalDebit = (float) ($totalDebit ?? 0);
$netFlow = $totalCredit - $totalDebit;
@endphp

<section class="section">
    <!-- Top Metric Cards (4-Column Balanced Grid) -->
    <div class="ba-metrics-grid mb-3">
        <div class="ba-metric-card" data-accent="blue">
            <div>
                <div class="ba-metric-lbl">Bank Accounts</div>
                <div class="ba-metric-val">{{ number_format($totalAccounts) }}</div>
            </div>
            <div class="ba-metric-icon" style="background: #e0f2fe; color: #0284c7;">
                <i class="bi bi-bank2" aria-hidden="true"></i>
            </div>
        </div>

        <div class="ba-metric-card" data-accent="navy">
            <div>
                <div class="ba-metric-lbl">Total Balance</div>
                <div class="ba-metric-val">₹ {{ number_format($totalBalance, 2) }}</div>
            </div>
            <div class="ba-metric-icon" style="background: #e0e7ff; color: #1d3557;">
                <i class="bi bi-cash-stack" aria-hidden="true"></i>
            </div>
        </div>

        <div class="ba-metric-card" data-accent="green">
            <div>
                <div class="ba-metric-lbl">Total Credits (+)</div>
                <div class="ba-metric-val text-success">₹ {{ number_format($totalCredit, 2) }}</div>
            </div>
            <div class="ba-metric-icon" style="background: #dcfce7; color: #16a34a;">
                <i class="bi bi-arrow-down-left" aria-hidden="true"></i>
            </div>
        </div>

        <div class="ba-metric-card" data-accent="red">
            <div>
                <div class="ba-metric-lbl">Total Debits (-)</div>
                <div class="ba-metric-val text-danger">₹ {{ number_format($totalDebit, 2) }}</div>
            </div>
            <div class="ba-metric-icon" style="background: #fee2e2; color: #dc2626;">
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </div>
        </div>
    </div>

    <!-- Analytics Charts Row -->
    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="ba-chart-card">
                <div class="ba-panel-header">
                    <h2 class="ba-panel-title">
                        <i class="bi bi-pie-chart-fill text-primary" aria-hidden="true"></i>Account Status Breakdown
                    </h2>
                    <span class="badge bg-light text-secondary border rounded-pill" style="font-size: 0.72rem;">
                        Total: {{ number_format($totalAccounts) }}
                    </span>
                </div>
                <div class="ba-chart-body">
                    <div class="ba-chart-wrap">
                        <canvas id="baAccountsDonutChart"></canvas>
                    </div>
                    <div class="ba-summary-strip">
                        <div class="ba-mini-stat">
                            <span class="small text-secondary fw-semibold">Active</span>
                            <span class="fw-bold text-success">{{ number_format($activeAccounts) }}</span>
                        </div>
                        <div class="ba-mini-stat">
                            <span class="small text-secondary fw-semibold">Inactive</span>
                            <span class="fw-bold">{{ number_format($inactiveAccounts) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="ba-chart-card">
                <div class="ba-panel-header">
                    <h2 class="ba-panel-title">
                        <i class="bi bi-bar-chart-fill text-primary" aria-hidden="true"></i>Cash Flow Overview
                    </h2>
                    <a href="{{ route('ba.transactions.index') }}" class="small fw-semibold text-primary text-decoration-none">Transactions ›</a>
                </div>
                <div class="ba-chart-body">
                    <div class="ba-chart-wrap">
                        <canvas id="baCashFlowBarChart"></canvas>
                    </div>
                    <div class="ba-summary-strip">
                        <div class="ba-mini-stat">
                            <span class="small text-secondary fw-semibold">Credits</span>
                            <span class="fw-bold text-success">₹ {{ number_format($totalCredit, 2) }}</span>
                        </div>
                        <div class="ba-mini-stat">
                            <span class="small text-secondary fw-semibold">Debits</span>
                            <span class="fw-bold text-danger">₹ {{ number_format($totalDebit, 2) }}</span>
                        </div>
                        <div class="ba-mini-stat">
                            <span class="small text-secondary fw-semibold">Net Flow</span>
                            <span class="fw-bold {{ $netFlow >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $netFlow >= 0 ? '+' : '-' }} ₹ {{ number_format(abs($netFlow), 2) }}
                            </span>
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
        const activeAccounts = Number("{{ $activeAccounts }}");
        const inactiveAccounts = Number("{{ $inactiveAccounts }}");
        const totalCredit = Number("{{ $totalCredit }}");
        const totalDebit = Number("{{ $totalDebit }}");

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

        const donutCtx = document.getElementById('baAccountsDonutChart');
        if (donutCtx) {
            donutChart = new Chart(donutCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: ['Active Accounts', 'Inactive Accounts'],
                    datasets: [{
                        data: [activeAccounts, inactiveAccounts],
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

        const barCtx = document.getElementById('baCashFlowBarChart');
        if (barCtx) {
            barChart = new Chart(barCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: ['Total Credits (+)', 'Total Debits (-)'],
                    datasets: [{
                        label: 'Amount (₹)',
                        data: [totalCredit, totalDebit],
                        backgroundColor: ['#16a34a', '#dc2626'],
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
    });
</script>
@endsection