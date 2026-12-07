@extends('pc.layouts.app')

@section('content')
<style>
   .pc-summary-strip {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      align-items: center;
      padding: 8px 10px;
      margin-bottom: 12px;
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      box-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);
   }
   .pc-summary-item {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
      padding: 4px 16px;
      border-right: 1px solid #e8edf4;
   }
   .pc-summary-item:last-child {
      border-right: 0;
   }
   .pc-summary-icon {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 34px;
      height: 34px;
      flex: 0 0 auto;
      border-radius: 9px;
      font-size: 15px;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.6);
   }
   .pc-summary-icon-total {
      background: #e0e7ff;
      color: #1d3557;
   }
   .pc-summary-icon-cash {
      background: #dcfce7;
      color: #16a34a;
   }
   .pc-summary-icon-deductible {
      background: #fee2e2;
      color: #dc2626;
   }
   .pc-summary-icon-other {
      background: #e0f2fe;
      color: #0284c7;
   }
   .pc-summary-value {
      color: #0f172a;
      font-size: 0.98rem;
      font-weight: 800;
      line-height: 1.15;
      white-space: nowrap;
   }
   .pc-summary-label {
      color: #64748b;
      font-size: 0.66rem;
      font-weight: 700;
      letter-spacing: 0.25px;
      text-transform: uppercase;
   }
   .pc-table-card {
      overflow: hidden;
      background: #ffffff;
      border: 1px solid rgba(15, 23, 42, 0.08);
      border-radius: 14px;
      box-shadow: 0 3px 14px rgba(15, 23, 42, 0.045);
   }
   .pc-table-head-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      padding: 11px 16px;
      background: linear-gradient(180deg, #ffffff 0%, #fbfcfe 100%);
      border-bottom: 1px solid #e2e8f0;
   }
   .pc-table-title {
      margin: 0;
      color: #0f172a;
      font-size: 0.9rem;
      font-weight: 800;
   }
   .pc-table thead th {
      padding: 10px 12px;
      background: #f8fafc;
      border-bottom: 1px solid #e2e8f0;
      color: #64748b;
      font-size: 0.69rem;
      letter-spacing: 0.35px;
      text-transform: uppercase;
      white-space: nowrap;
   }
   .pc-table tbody td {
      padding: 9px 12px;
      border-bottom: 1px solid #f1f5f9;
      font-size: 0.82rem;
   }
   .pc-table tbody tr:last-child td {
      border-bottom: 0;
   }
   .pc-empty-state {
      padding: 20px 12px !important;
      color: #64748b;
      text-align: center;
   }
   .pc-empty-icon {
      display: inline-flex;
      width: 40px;
      height: 40px;
      align-items: center;
      justify-content: center;
      border-radius: 12px;
      background: #edf4ff;
      color: #1d3557;
      font-size: 19px;
   }
   .pc-view-all {
      border-radius: 8px;
      font-size: 0.78rem;
   }
   [data-theme="dark"] .pc-summary-strip,
   [data-theme="dark"] .pc-table-card {
      background: var(--bs-body-bg) !important;
      border-color: rgba(255, 255, 255, 0.14);
   }
   [data-theme="dark"] .pc-summary-value,
   [data-theme="dark"] .pc-table-title {
      color: #f1f5f9;
   }
   [data-theme="dark"] .pc-summary-label,
   [data-theme="dark"] .pc-empty-state {
      color: #a6b4c6;
   }
   [data-theme="dark"] .pc-summary-icon-total {
      background: rgba(99, 102, 241, 0.18);
      color: #a5b4fc;
   }
   [data-theme="dark"] .pc-summary-icon-cash {
      background: rgba(22, 163, 74, 0.16);
      color: #4ade80;
   }
   [data-theme="dark"] .pc-summary-icon-deductible {
      background: rgba(220, 38, 38, 0.16);
      color: #fca5a5;
   }
   [data-theme="dark"] .pc-summary-icon-other {
      background: rgba(14, 165, 233, 0.16);
      color: #7dd3fc;
   }
   [data-theme="dark"] .pc-table-head-bar {
      border-bottom-color: rgba(255, 255, 255, 0.12);
      background: #182638;
   }
   [data-theme="dark"] .pc-summary-item {
      border-right-color: rgba(255, 255, 255, 0.12);
   }
   [data-theme="dark"] .pc-summary-item:last-child {
      border-right: 0;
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
   [data-theme="dark"] .pc-table .text-dark {
      color: #f1f5f9 !important;
   }
   [data-theme="dark"] .pc-empty-icon {
      background: rgba(96, 165, 250, 0.14);
      color: #93c5fd;
   }
   @media (max-width: 767.98px) {
      .pc-summary-strip {
         grid-template-columns: repeat(2, minmax(0, 1fr));
      }
      .pc-summary-item:nth-child(2n) {
         border-right: 0;
      }
      .pc-summary-item:nth-child(-n+2) {
         border-bottom: 1px solid #e8edf4;
      }
      .pc-summary-item:nth-child(n+3) {
         padding-top: 10px;
      }
      [data-theme="dark"] .pc-summary-item:nth-child(-n+2) {
         border-bottom-color: rgba(255, 255, 255, 0.12);
      }
   }
   @media (max-width: 420px) {
      .pc-summary-strip {
         grid-template-columns: 1fr;
      }
      .pc-summary-item {
         border-right: 0;
         border-bottom: 1px solid #e8edf4;
         padding: 8px 12px;
      }
      .pc-summary-item:nth-child(-n+2) {
         border-bottom: 1px solid #e8edf4;
      }
      .pc-summary-item:last-child {
         border-bottom: 0;
      }
      [data-theme="dark"] .pc-summary-item {
         border-bottom-color: rgba(255, 255, 255, 0.12);
      }
   }
</style>

<section class="section">
   <div class="pc-summary-strip">
      <div class="pc-summary-item">
         <div class="pc-summary-icon pc-summary-icon-total"><i class="bi bi-wallet2"></i></div>
         <div>
            <div class="pc-summary-value">&#8377;{{ number_format((float) ($totalAmount ?? $totalDisbursed ?? 0), 2) }}</div>
            <div class="pc-summary-label">Total Disbursed</div>
         </div>
      </div>
      <div class="pc-summary-item">
         <div class="pc-summary-icon pc-summary-icon-cash"><i class="bi bi-cash-stack"></i></div>
         <div>
            <div class="pc-summary-value">&#8377;{{ number_format((float) ($cashInHandBalance ?? 0), 2) }}</div>
            <div class="pc-summary-label">Cash on Hand</div>
         </div>
      </div>
      <div class="pc-summary-item">
         <div class="pc-summary-icon pc-summary-icon-deductible"><i class="bi bi-person-vcard"></i></div>
         <div>
            <div class="pc-summary-value">&#8377;{{ number_format((float) ($deductibleAmount ?? 0), 2) }}</div>
            <div class="pc-summary-label">Salary Deductible</div>
         </div>
      </div>
      <div class="pc-summary-item">
         <div class="pc-summary-icon pc-summary-icon-other"><i class="bi bi-receipt"></i></div>
         <div>
            <div class="pc-summary-value">&#8377;{{ number_format((float) ($nonDeductibleAmount ?? 0), 2) }}</div>
            <div class="pc-summary-label">Non-Deductible</div>
         </div>
      </div>
   </div>

   <div class="pc-table-card">
      <div class="pc-table-head-bar">
         <h2 class="pc-table-title"><i class="bi bi-clock-history text-primary me-1"></i>Recent Petty Cash Entries</h2>
         <a href="{{ route('pc.transactions.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold pc-view-all">
            <i class="bi bi-list-ul me-1"></i>View All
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
                  <td>{{ $tx->transactionType->type_name ?? 'Labour Expense' }}</td>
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
                  <td colspan="5" class="pc-empty-state">
                     <span class="pc-empty-icon"><i class="bi bi-wallet2"></i></span>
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
