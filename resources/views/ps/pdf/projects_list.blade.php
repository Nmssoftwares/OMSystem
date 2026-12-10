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
        font-size: 8.5px;
        line-height: 1.3;
        vertical-align: top;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    table.ps-pdf-table th {
        background-color: #1d3557;
        color: #ffffff;
        font-size: 7.5px;
        letter-spacing: 0.2px;
        text-transform: uppercase;
    }

    table.ps-pdf-table tr:nth-child(even) {
        background-color: #f8fafc;
    }

    .ps-pdf-muted {
        color: #64748b;
        font-size: 7.5px;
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
            <th width="4%">#</th>
            <th width="22%">Project &amp; Site</th>
            <th width="16%">Owner</th>
            <th width="12%">Type</th>
            <th width="15%">Site Incharge</th>
            <th width="11%" style="text-align: right;">Budget (₹)</th>
            <th width="11%">Timeline</th>
            <th width="9%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($projects as $index => $project)
        @php
        $incharge = $project->siteIncharge;
        $inchargeName = 'NA';
        if ($incharge) {
        $fullName = trim(($incharge->first_name ?? '') . ' ' . ($incharge->last_name ?? ''));
        $inchargeName = $fullName !== '' ? $fullName : ($incharge->name ?? ('User #' . $incharge->id));
        }
        @endphp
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
            <td>{{ $project->projectType->type_name ?? 'NA' }}</td>
            <td>
                {{ $inchargeName }}
                @if($incharge && !empty($incharge->phone))
                <br><span class="ps-pdf-muted">{{ $incharge->phone }}</span>
                @endif
            </td>
            <td style="text-align: right;">
                @if($project->contract_value !== null && $project->contract_value !== '')
                ₹{{ number_format((float) $project->contract_value, 2) }}
                @else
                <span class="ps-pdf-muted">-</span>
                @endif
            </td>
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
            <td colspan="8" class="ps-pdf-empty">No projects found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection