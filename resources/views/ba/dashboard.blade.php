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
                        <h3 class="fw-bold text-primary mt-1 mb-0">₹ {{ number_format($totalBalance ?? 0, 2) }}</h3>
                    </div>
                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #ede9fe; color: #7c3aed;">
                        <i class="bi bi-cash-stack fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection