@extends('pdf.master_layout')

@section('title', 'Project Payments & Receipts')

@section('content')
<style>
    .ps-pay-pdf-title {
        margin: 0 0 8px;
        padding: 0 0 7px;
        border-bottom: 2px solid #1d3557;
        color: #1d3557;
        font-size: 14px;
        font-weight: bold;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    .ps-pay-pdf-meta {
        margin-bottom: 8px;
        font-size: 8.5px;
        color: #475569;
    }

    table.ps-pay-pdf-table {
        width: 100%;
        margin-top: 6px;
        border-collapse: collapse;
        table-layout: fixed;
    }

    table.ps-pay-pdf-table thead {
        display: table-header-group;
    }

    table.ps-pay-pdf-table tr {
        page-break-inside: avoid;
    }

    table.ps-pay-pdf-table th,
    table.ps-pay-pdf-table td {
        padding: 5px 6px;
        border: 1px solid #cbd5e1;
        font-size: 8.5px;
        line-height: 1.3;
        vertical-align: top;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    table.ps-pay-pdf-table th {
        background-color: #1d3557;
        color: #ffffff;
        font-size: 7.5px;
        letter-spacing: 0.2px;
        text-transform: uppercase;
    }

    table.ps-pay-pdf-table tr:nth-child(even) {
        background-color: #f8fafc;
    }

    table.ps-pay-pdf-table tfoot td {
        background-color: #f1f5f9;
        font-weight: bold;
    }

    .ps-pay-pdf-muted {
        color: #64748b;
        font-size: 7.5px;
    }

    .ps-pay-pdf-empty {
        padding: 12px 6px !important;
        color: #64748b;
        text-align: center;
    }
</style>

<h3 class="ps-pay-pdf-title">Project Payments &amp; Receipts</h3>

<div class="ps-pay-pdf-meta">
    @if(!empty($selectedProject))
    <strong>Project Filter:</strong> {{ $selectedProject->project_name }}
    @if(!empty($selectedProject->project_label)) ({{ $selectedProject->project_label }}) @endif
    @else
    <strong>Scope:</strong> All Company Projects
    @endif
</div>

<table class="report-table ps-pay-pdf-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="16%">Receipt / Ref</th>
            <th width="23%">Project / Site</th>
            <th width="13%">Date / Stage</th>
            <th width="26%">Mode &amp; Account</th>
            <th width="18%" style="text-align: right;">Amount (₹)</th>
        </tr>
    </thead>
    <tbody>
        @forelse($payments as $index => $payment)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                <strong>{{ $payment->receipt_no ?? ('#' . $payment->id) }}</strong>
                @if(!empty($payment->reference_no))
                <br><span class="ps-pay-pdf-muted">Ref: {{ $payment->reference_no }}</span>
                @endif
            </td>
            <td>
                <strong>{{ $payment->project->project_name ?? 'NA' }}</strong>
                @if(!empty($payment->project->owner_name))
                <br><span class="ps-pay-pdf-muted">Owner: {{ $payment->project->owner_name }}</span>
                @endif
            </td>
            <td>
                {{ $payment->payment_date ? \Carbon\Carbon::parse($payment->payment_date)->format('d-m-Y') : '-' }}
                @if(!empty($payment->payment_type))
                <br><span class="ps-pay-pdf-muted">{{ $payment->payment_type }}</span>
                @endif
            </td>
            <td>
                {{ $payment->payment_mode ?? 'Bank Transfer' }}
                @if($payment->companyAccount)
                <br><span class="ps-pay-pdf-muted">{{ $payment->companyAccount->bank_name }} ({{ $payment->companyAccount->account_number }})</span>
                @endif
                @if(!empty($payment->remarks))
                <br><span class="ps-pay-pdf-muted">{{ $payment->remarks }}</span>
                @endif
            </td>
            <td style="text-align: right;">
                <strong>₹{{ number_format((float) $payment->amount, 2) }}</strong>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="ps-pay-pdf-empty">No project payments found.</td>
        </tr>
        @endforelse
    </tbody>
    @if($payments->isNotEmpty())
    <tfoot>
        <tr>
            <td colspan="5" style="text-align: right;">Total Received</td>
            <td style="text-align: right;">₹{{ number_format((float) ($totalAmount ?? 0), 2) }}</td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection