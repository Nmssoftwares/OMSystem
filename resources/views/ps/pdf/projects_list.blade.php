@extends('pdf.master_layout')

@section('title', 'Construction Projects Directory')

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
        padding: 5px 6px;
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

    .ps-pdf-muted {
        color: #64748b;
        font-size: 8px;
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
        padding: 12px 6px !important;
        color: #64748b;
        text-align: center;
    }
</style>

<h3 class="ps-pdf-title">Construction Projects Directory</h3>

<table class="report-table ps-pdf-table">
    <thead>
        <tr>
            <th width="5%">#</th>
            <th width="29%">Project Name</th>
            <th width="19%">Owner Name</th>
            <th width="14%">Type</th>
            <th width="18%">Timeline</th>
            <th width="15%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($projects as $index => $project)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                <strong>{{ $project->project_name }}</strong>
                @if($project->project_label)
                <span class="ps-pdf-muted">({{ $project->project_label }})</span>
                @endif
                @if($project->project_address)
                <br><span class="ps-pdf-muted">{{ $project->project_address }}</span>
                @endif
            </td>
            <td>
                {{ $project->owner_name ?? 'NA' }}
                @if($project->owner_label)
                <br><span class="ps-pdf-muted">Label: {{ $project->owner_label }}</span>
                @endif
            </td>
            <td>{{ $project->project_type ?? 'NA' }}</td>
            <td>
                <span class="ps-pdf-muted">
                    {{ $project->start_date ? \Carbon\Carbon::parse($project->start_date)->format('d-m-Y') : '-' }}
                    <br>to
                    {{ $project->end_date ? \Carbon\Carbon::parse($project->end_date)->format('d-m-Y') : '-' }}
                </span>
            </td>
            <td style="text-align: center;">
                @if((int)$project->status === 1)
                <span class="ps-pdf-active">Active</span>
                @else
                <span class="ps-pdf-inactive">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" class="ps-pdf-empty">No projects found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection