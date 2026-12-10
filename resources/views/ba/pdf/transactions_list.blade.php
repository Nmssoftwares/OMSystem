@extends('pdf.master_layout')

@section('title', 'Bank Transactions Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Bank Transactions / Ledger &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="5%" style="text-align: center;">#</th>
            <th width="12%">Date</th>
            <th width="22%">Bank Account</th>
            <th width="10%">Type</th>
            <th width="13%">Amount</th>
            <th width="13%">Balance After</th>
            <th width="16%">Mode / Ref</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $index => $tx)
        @php
        $isCredit = (int) $tx->type === \App\Models\BaTransaction::TYPE_CREDIT;
        $modeLabel = $tx->payment_mode ? (\App\Models\BaTransaction::PAYMENT_MODES[(int) $tx->payment_mode] ?? '-') : '-';
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>{{ $tx->transaction_date ? $tx->transaction_date->format('d-m-Y') : '-' }}</td>
            <td>
                <strong>{{ $tx->bankAccount->bank_name ?? 'N/A' }}</strong><br>
                <small style="color: #666;">A/C: {{ $tx->bankAccount->account_number ?? '-' }}</small>
            </td>
            <td>
                @if($isCredit)
                <span style="color: #065f46; font-weight: bold;">Credit (+)</span>
                @else
                <span style="color: #991b1b; font-weight: bold;">Debit (-)</span>
                @endif
            </td>
            <td>
                <strong style="color: {{ $isCredit ? '#065f46' : '#991b1b' }};">
                    {{ $isCredit ? '+' : '-' }} {{ number_format((float) ($tx->amount ?? 0), 2) }}
                </strong>
            </td>
            <td>{{ number_format((float) ($tx->balance_after ?? 0), 2) }}</td>
            <td>
                <small>Mode: {{ $modeLabel }}</small>
                @if($tx->reference_no)
                <br><small style="color: #555;">Ref: {{ $tx->reference_no }}</small>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align: center; color: #777; padding: 20px;">No transactions found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection