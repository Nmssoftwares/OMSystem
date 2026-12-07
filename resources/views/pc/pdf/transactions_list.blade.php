@extends('pdf.master_layout')

@section('title', 'Petty Cash & Labour Advances Report')

@section('content')
<style>
    .pc-pdf-title {
        margin: 0 0 8px;
        padding: 0 0 7px;
        border-bottom: 2px solid #1d3557;
        color: #1d3557;
        font-size: 13px;
        font-weight: bold;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }
    table.pc-pdf-table {
        width: 100%;
        margin-top: 6px;
        border-collapse: collapse;
        table-layout: fixed;
    }
    table.pc-pdf-table thead {
        display: table-header-group;
    }
    table.pc-pdf-table tr {
        page-break-inside: avoid;
    }
    table.pc-pdf-table th,
    table.pc-pdf-table td {
        padding: 5px 6px;
        border: 1px solid #cbd5e1;
        font-size: 8.5px;
        line-height: 1.3;
        vertical-align: top;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }
    table.pc-pdf-table th {
        background-color: #1d3557;
        color: #ffffff;
        font-size: 8px;
        letter-spacing: 0.2px;
        text-transform: uppercase;
    }
    table.pc-pdf-table tr:nth-child(even) {
        background-color: #f8fafc;
    }
    .pc-pdf-muted {
        color: #64748b;
        font-size: 8px;
    }
    .pc-pdf-amount {
        color: #047857;
        font-weight: bold;
    }
    .pc-pdf-empty {
        padding: 12px 6px !important;
        color: #64748b;
        text-align: center;
    }
</style>

<h3 class="pc-pdf-title">Petty Cash & Labour Advances Report</h3>

<table class="report-table pc-pdf-table">
    <thead>
        <tr>
            <th width="25%">Worker Name</th>
            <th width="12%">Amount</th>
            <th width="16%">Type</th>
            <th width="13%">Date</th>
            <th width="17%">Given By</th>
            <th width="17%">Notes</th>
        </tr>
    </thead>
    <tbody>
        @forelse($transactions as $index => $tx)
        <tr>
            <td>
                <strong>{{ $tx->user ? $tx->user->first_name . ' ' . ($tx->user->last_name ?? '') : 'General Expense' }}</strong>
                @if($tx->user && $tx->user->phone)
                <br><span class="pc-pdf-muted">Phone: {{ $tx->user->phone }}</span>
                @endif
            </td>
            <td>
                <span class="pc-pdf-amount">{{ number_format($tx->amount ?? 0, 0) }}</span>
            </td>
            <td>
                @if($tx->transaction_type == 1)
                <span>Advance</span>
                @elseif($tx->transaction_type == 2)
                <span>Daily Expense</span>
                @else
                <span>Other</span>
                @endif
            </td>
            <td>
                <small class="pc-pdf-muted">
                    {{ $tx->transaction_date ? \Carbon\Carbon::parse($tx->transaction_date)->format('d-m-Y') : '-' }}
                </small>
            </td>
            <td>{{ $tx->admin ? $tx->admin->first_name : 'System' }}</td>
            <td>
                <span class="pc-pdf-muted">{{ $tx->notes ?: '-' }}</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="pc-pdf-empty">No petty cash transactions found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection