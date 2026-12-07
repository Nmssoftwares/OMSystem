@extends('pdf.master_layout')

@section('title', 'Project Types Directory')

@section('content')
<style>
    .ps-pdf-title {
        margin: 0 0 8px;
        padding: 0 0 7px;
        border-bottom: 2px solid #1d3557;
        color: #1d3557;
        font-size: 14px;
        font-weight: bold;
        letter-spacing: 0.3px;
        text-transform: uppercase;
    }

    table.ps-pdf-table {
        width: 100%;
        margin-top: 6px;
        border-collapse: collapse;
        table-layout: fixed;
    }

    table.ps-pdf-table thead {
        display: table-header-group;
    }

    table.ps-pdf-table tr {
        page-break-inside: avoid;
    }

    table.ps-pdf-table th,
    table.ps-pdf-table td {
        padding: 5px 7px;
        border: 1px solid #cbd5e1;
        font-size: 9px;
        line-height: 1.3;
        vertical-align: top;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    table.ps-pdf-table th {
        background-color: #1d3557;
        color: #ffffff;
        font-size: 8px;
        letter-spacing: 0.25px;
        text-transform: uppercase;
    }

    table.ps-pdf-table tr:nth-child(even) {
        background-color: #f8fafc;
    }

    .ps-pdf-active {
        color: #047857;
        font-weight: bold;
    }

    .ps-pdf-inactive {
        color: #b91c1c;
        font-weight: bold;
    }

    .ps-pdf-empty {
        padding: 12px 7px !important;
        color: #64748b;
        text-align: center;
    }
</style>

<h3 class="ps-pdf-title">Project Types Directory</h3>

<table class="report-table ps-pdf-table">
    <thead>
        <tr>
            <th width="8%">#</th>
            <th width="67%">Project Type Name</th>
            <th width="25%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($projectTypes as $index => $type)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td><strong>{{ $type->type_name }}</strong></td>
            <td style="text-align: center;">
                @if((int)$type->status === 1)
                <span class="ps-pdf-active">Active</span>
                @else
                <span class="ps-pdf-inactive">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="3" class="ps-pdf-empty">No project types found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection