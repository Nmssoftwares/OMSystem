@extends('pdf.master_layout')

@section('title', 'Monthly Payroll Sheet - ' . ($monthLabel ?? ''))

@section('content')
<style>
    .pr-pdf-title {
        margin: 0 0 8px;
        padding: 0 0 7px;
        border-bottom: 2px solid #1d3557;
        color: #1d3557;
        font-size: 13px;
        font-weight: bold;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .pr-pdf-meta {
        margin: 0 0 8px;
        font-size: 9px;
        color: #475569;
    }

    table.pr-pdf-table {
        width: 100%;
        margin-top: 6px;
        border-collapse: collapse;
        table-layout: fixed;
        font-family: 'DejaVu Sans', sans-serif;
    }

    table.pr-pdf-table thead {
        display: table-header-group;
    }

    table.pr-pdf-table tr {
        page-break-inside: avoid;
    }

    table.pr-pdf-table th,
    table.pr-pdf-table td {
        padding: 5px 6px;
        border: 1px solid #cbd5e1;
        font-size: 8.5px;
        line-height: 1.3;
        vertical-align: top;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    table.pr-pdf-table th {
        background-color: #1d3557;
        color: #ffffff;
        font-size: 7.5px;
        letter-spacing: 0.25px;
        text-transform: uppercase;
    }

    table.pr-pdf-table tbody tr:nth-child(even) {
        background-color: #f8fafc;
    }

    table.pr-pdf-table tfoot td {
        background-color: #f1f5f9;
        font-weight: bold;
        color: #0f172a;
    }

    .pr-pdf-paid {
        color: #047857;
        font-weight: bold;
    }

    .pr-pdf-pending {
        color: #b45309;
        font-weight: bold;
    }

    .pr-pdf-empty {
        padding: 12px 7px !important;
        color: #64748b;
        text-align: center;
    }

    .text-right {
        text-align: right;
    }

    .text-center {
        text-align: center;
    }
</style>

<h3 class="pr-pdf-title">Monthly Payroll Sheet &mdash; {{ $monthLabel ?? '' }}</h3>
<div class="pr-pdf-meta">Generated on: {{ now()->format('d-M-Y H:i') }}</div>

<table class="report-table pr-pdf-table">
    <thead>
        <tr>
            <th class="text-center" style="width: 4%;">#</th>
            <th style="width: 21%;">Employee / Staff</th>
            <th style="width: 14%;">Designation</th>
            <th class="text-center" style="width: 8%;">Units</th>
            <th class="text-right" style="width: 9%;">Rate</th>
            <th class="text-right" style="width: 10%;">Gross</th>
            <th class="text-right" style="width: 9%;">Advance</th>
            <th class="text-right" style="width: 8%;">Bonus</th>
            <th class="text-right" style="width: 10%;">Net Payable</th>
            <th class="text-center" style="width: 7%;">Status</th>
            <th style="width: 8%;">Paid Date</th>
        </tr>
    </thead>
    <tbody>
        @php
        $sumGross = 0.0;
        $sumAdvance = 0.0;
        $sumBonus = 0.0;
        $sumNet = 0.0;
        @endphp
        @forelse($records ?? [] as $index => $row)
        @php
        $u = $row->user;
        $fullName = $u ? trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) : 'N/A';
        $code = !empty($u?->employee_code) ? '[' . $u->employee_code . '] ' : '';
        $gross = (float) ($row->gross_amount ?? 0);
        $advance = (float) ($row->advance_deducted ?? 0);
        $bonus = (float) ($row->bonus_amount ?? 0);
        $net = (float) ($row->net_payable ?? 0);
        $isPaid = (int) ($row->status ?? 0) === \App\Models\PrPayroll::STATUS_PAID;

        $sumGross += $gross;
        $sumAdvance += $advance;
        $sumBonus += $bonus;
        $sumNet += $net;
        @endphp
        <tr>
            <td class="text-center">{{ $index + 1 }}</td>
            <td><strong>{{ $code }}{{ $fullName ?: 'N/A' }}</strong></td>
            <td>{{ $u->designation ?? '-' }}</td>
            <td class="text-center">{{ number_format((float) ($row->total_day_units ?? 0), 1) }}</td>
            <td class="text-right">₹{{ number_format((float) ($row->daily_rate ?? 0), 0) }}</td>
            <td class="text-right">₹{{ number_format($gross, 2) }}</td>
            <td class="text-right">₹{{ number_format($advance, 2) }}</td>
            <td class="text-right">₹{{ number_format($bonus, 2) }}</td>
            <td class="text-right"><strong>₹{{ number_format($net, 2) }}</strong></td>
            <td class="text-center">
                <span class="{{ $isPaid ? 'pr-pdf-paid' : 'pr-pdf-pending' }}">
                    {{ $isPaid ? 'Paid' : 'Pending' }}
                </span>
            </td>
            <td>{{ !empty($row->paid_date) ? \Illuminate\Support\Carbon::parse($row->paid_date)->format('d-M-Y') : '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="11" class="pr-pdf-empty">No payroll records found for {{ $monthLabel ?? 'this month' }}.</td>
        </tr>
        @endforelse
    </tbody>
    @if(!empty($records) && count($records) > 0)
    <tfoot>
        <tr>
            <td colspan="5" class="text-right">Total</td>
            <td class="text-right">₹{{ number_format($sumGross, 2) }}</td>
            <td class="text-right">₹{{ number_format($sumAdvance, 2) }}</td>
            <td class="text-right">₹{{ number_format($sumBonus, 2) }}</td>
            <td class="text-right">₹{{ number_format($sumNet, 2) }}</td>
            <td colspan="2"></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection