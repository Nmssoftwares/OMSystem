@extends('pc.layouts.app')

@section('content')
<section class="section">
   <!-- Summary Metric Cards -->
   <div class="row g-3 mb-4">
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Total Disbursed</small>
            <h4 class="fw-bold text-dark mb-0 mt-1">&#8377;{{ number_format((float) ($totalAmount ?? $totalDisbursed ?? 0), 2) }}</h4>
         </div>
      </div>
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Cash in Hand (Galla)</small>
            <h4 class="fw-bold text-success mb-0 mt-1">&#8377;{{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</h4>
         </div>
      </div>
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Salary Deductible</small>
            <h4 class="fw-bold text-danger mb-0 mt-1">&#8377;{{ number_format((float) ($deductibleAmount ?? 0), 2) }}</h4>
         </div>
      </div>
      <div class="col-md-3 col-6">
         <div class="card-soft p-3 bg-white shadow-sm h-100" style="border-radius: 12px;">
            <small class="text-muted text-uppercase fw-bold d-block">Non-Deductible Kharcha</small>
            <h4 class="fw-bold text-primary mb-0 mt-1">&#8377;{{ number_format((float) ($nonDeductibleAmount ?? 0), 2) }}</h4>
         </div>
      </div>
   </div>

   <!-- Recent Entries Table -->
   <div class="row">
      <div class="col-lg-12">
         <div class="card-soft p-4 bg-white shadow-sm" style="border-radius: 12px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
               <h6 class="fw-bold text-dark mb-0">Recent Petty Cash Entries</h6>
               <div class="d-flex gap-2">
                  <a href="{{ route('pc.transactions.create') }}" class="btn btn-sm px-3" style="background-color: #334e68; color: #fff; border-radius: 6px; font-weight: 600;">
                     <i class="bi bi-plus-lg me-1"></i> Add Entry
                  </a>
                  <a href="{{ route('pc.transactions.index') }}" class="btn btn-sm btn-outline-primary" style="border-radius: 6px;">
                     View All Entries
                  </a>
               </div>
            </div>

            <div class="table-responsive">
               <table class="table table-hover align-middle mb-0">
                  <thead>
                     <tr>
                        <th>Worker / Labour</th>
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
                        <td>{{ $tx->transactionType->type_name ?? 'Labour Kharcha' }}</td>
                        <td>
                           @if($tx->payment_mode === 'bank' && $tx->bankAccount)
                           {{ $tx->bankAccount->bank_name }} ({{ $tx->bankAccount->account_number }})
                           @else
                           Cash
                           @endif
                        </td>
                        <td>{{ $tx->transaction_date ? \Carbon\Carbon::parse($tx->transaction_date)->format('d-M-Y') : '-' }}</td>
                        <td class="text-end fw-bold text-success">&#8377;{{ number_format((float) ($tx->amount ?? 0), 2) }}</td>
                     </tr>
                     @empty
                     <tr>
                        <td colspan="5" class="text-center text-muted py-4">No recent petty cash entries found.</td>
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