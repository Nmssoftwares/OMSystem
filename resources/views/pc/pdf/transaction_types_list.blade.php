@extends('pdf.master_layout')

@section('title', 'Transaction Types & Salary Deduction Report')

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
        padding: 5px 7px;
        border: 1px solid #cbd5e1;
        font-size: 9px;
        line-height: 1.3;
        vertical-align: top;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }
    table.pc-pdf-table th {
        background-color: #1d3557;
        color: #ffffff;
        font-size: 8px;
        letter-spacing: 0.25px;
        text-transform: uppercase;
    }
    table.pc-pdf-table tr:nth-child(even) {
        background-color: #f8fafc;
    }
    .pc-pdf-active {
        color: #047857;
        font-weight: bold;
    }
    .pc-pdf-inactive {
        color: #b91c1c;
        font-weight: bold;
    }
    .pc-pdf-empty {
        padding: 12px 7px !important;
        color: #64748b;
        text-align: center;
    }
</style>

<h3 class="pc-pdf-title">Transaction Types & Salary Deduction Report</h3>

<table class="report-table pc-pdf-table">
    <thead>
        <tr>
            <th width="8%">#</th>
            <th width="42%">Type Name</th>
            <th width="25%" style="text-align: center;">Deduct From Salary</th>
            <th width="25%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($types as $index => $type)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                <strong>{{ $type->type_name }}</strong>
            </td>
            <td style="text-align: center;">
                @if((int) $type->is_deduct_from_salary === 1)
                <span class="pc-pdf-active">Yes (Deduct)</span>
                @else
                <span>No (Do Not Deduct)</span>
                @endif
            </td>
            <td style="text-align: center;">
                @if((int) $type->status === 1)
                <span class="pc-pdf-active">Active</span>
                @else
                <span class="pc-pdf-inactive">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="4" class="pc-pdf-empty">No transaction types found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection