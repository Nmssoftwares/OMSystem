@extends('ba.layouts.app')

@section('content')
<section class="section dashboard">
    <div class="row g-4">
        <!-- Total Bank Accounts -->
        <div class="col-md-4">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Bank Accounts</span>
                        <h3 class="fw-bold text-dark mt-1 mb-0">{{ $totalAccounts ?? 0 }}</h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #e0f2fe; color: #0284c7;">
                        <i class="bi bi-bank fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Accounts -->
        <div class="col-md-4">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Active Accounts</span>
                        <h3 class="fw-bold text-success mt-1 mb-0">{{ $activeAccounts ?? 0 }}</h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #dcfce7; color: #16a34a;">
                        <i class="bi bi-check-circle fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Balance -->
        <div class="col-md-4">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Balance</span>
                        <h3 class="fw-bold text-primary mt-1 mb-0">₹ {{ number_format((float) ($totalBalance ?? 0), 2) }}</h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #ede9fe; color: #7c3aed;">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Credit -->
        <div class="col-md-6">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Credits (+)</span>
                        <h4 class="fw-bold text-success mt-1 mb-0">₹ {{ number_format((float) ($totalCredit ?? 0), 2) }}</h4>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #dcfce7; color: #15803d;">
                        <i class="bi bi-arrow-down-left fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Debit -->
        <div class="col-md-6">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-muted small fw-semibold text-uppercase">Total Debits (-)</span>
                        <h4 class="fw-bold text-danger mt-1 mb-0">₹ {{ number_format((float) ($totalDebit ?? 0), 2) }}</h4>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #fee2e2; color: #b91c1c;">
                        <i class="bi bi-arrow-up-right fs-5"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="col-12">
            <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold text-dark mb-0">Recent Bank Transactions</h5>
                    <a href="{{ route('ba.transactions.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Account</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Balance After</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse(($recentTransactions ?? collect()) as $tx)
                            @php
                            $isCredit = (int) $tx->type === \App\Models\BaTransaction::TYPE_CREDIT;
                            @endphp
                            <tr>
                                <td>{{ $tx->transaction_date ? $tx->transaction_date->format('d-m-Y') : '-' }}</td>
                                <td>{{ $tx->bankAccount->bank_name ?? '-' }}</td>
                                <td>
                                    @if($isCredit)
                                    <span class="badge bg-success">Credit (+)</span>
                                    @else
                                    <span class="badge bg-danger">Debit (-)</span>
                                    @endif
                                </td>
                                <td class="fw-bold {{ $isCredit ? 'text-success' : 'text-danger' }}">
                                    {{ $isCredit ? '+' : '-' }} ₹ {{ number_format((float) ($tx->amount ?? 0), 2) }}
                                </td>
                                <td class="fw-semibold">₹ {{ number_format((float) ($tx->balance_after ?? 0), 2) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-3">No recent transactions found.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection