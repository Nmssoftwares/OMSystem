@extends('user.layouts.app')
@section('title', 'Petty Cash')
@section('content')
    <section class="card monthly-card shadow-sm overflow-hidden">
        <div class="d-flex justify-content-between align-items-center gap-2 p-3">
            <h2 class="fs-6 fw-semibold">Petty Cash History</h2>
            <span class="badge rounded-pill summary-tag">{{ $cash->count() }} {{ $cash->count() === 1 ? 'entry' : 'entries' }}</span>
        </div>
        <div class="table-responsive">
            <table class="table history table-striped table-hover align-middle mb-0">
                <thead><tr><th>Date</th><th>Type and notes</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                @forelse($cash as $item)
                    <tr>
                        <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($item->transaction_date)->format('d M') }}</td>
                        <td class="text-break"><div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <span class="badge rounded-pill bg-primary-subtle text-primary-emphasis text-wrap text-start">{{ $item->type_name ?? 'Other' }}</span>
                                <span class="badge rounded-pill {{ $item->is_deduct_from_salary ? 'bg-warning-subtle text-warning-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">
                                    {{ $item->is_deduct_from_salary ? 'Advance' : 'Not deducted' }}
                                </span>
                            </div>
                            <small class="d-block text-body-secondary">{{ $item->notes }}</small>
                        </td>
                        <td class="text-end fw-bold text-nowrap">₹{{ number_format($item->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-4"><i class="bi bi-wallet2 d-block fs-2 mb-2"></i>No petty cash records for this month.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
