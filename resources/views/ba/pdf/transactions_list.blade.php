@extends('pdf.master_layout')

@section('title', 'Bank Ledger & Transactions Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">Bank Ledger & Transactions Report</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="22%">Bank Account</th>
            <th width="10%">Type</th>
            <th width="14%">Amount</th>
            <th width="14%">Balance After</th>
            <th width="12%">Date</th>
            <th width="14%">Mode / Ref</th>
            <th width="14%" style="text-align: center;">Notes</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $tx)
        <tr>
            <td>
                <strong>{{ $tx->bankAccount->bank_name ?? '-' }}</strong>
                @if($tx->bankAccount && $tx->bankAccount->account_number)
                <br><span style="color: #666; font-size: 10px;">A/C: {{ $tx->bankAccount->account_number }}</span>
                @endif
            </td>
            <td>
                @if($tx->type === 'credit')
                <span style="color: #065f46; font-weight: bold;">Credit (+)</span>
                @else
                <span style="color: #991b1b; font-weight: bold;">Debit (-)</span>
                @endif
            </td>
            <td>
                <span style="color: {{ $tx->type === 'credit' ? '#065f46' : '#991b1b' }}; font-weight: bold;">
                    {{ $tx->type === 'credit' ? '+' : '-' }} {{ number_format($tx->amount ?? 0, 2) }}
                </span>
            </td>
            <td>
                <strong>{{ number_format($tx->balance_after ?? 0, 2) }}</strong>
            </td>
            <td>
                <small style="color: #666;">
                    {{ $tx->transaction_date ? \Carbon\Carbon::parse($tx->transaction_date)->format('d-m-Y') : '-' }}
                </small>
            </td>
            <td>
                <span>{{ $tx->payment_mode ?: '-' }}</span>
                @if($tx->reference_no)
                <br><span style="color: #666; font-size: 10px;">Ref: {{ $tx->reference_no }}</span>
                @endif
            </td>
            <td style="text-align: center;">
                <span style="color: #555; font-size: 10px;">{{ $tx->notes ?: '-' }}</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align: center; color: #777; padding: 20px;">No bank transactions found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection