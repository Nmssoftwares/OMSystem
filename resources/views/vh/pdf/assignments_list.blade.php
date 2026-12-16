@extends('pdf.master_layout')

@section('title', 'Site Assignments Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Site Assignments &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="6%" style="text-align: center;">#</th>
            <th width="18%">Vehicle</th>
            <th width="22%">Project Site</th>
            <th width="20%">Driver / Operator</th>
            <th width="22%">Period</th>
            <th width="12%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($assignments as $index => $asg)
        @php
        $drvName = trim(($asg->driver_first_name ?? '') . ' ' . ($asg->driver_last_name ?? ''));
        $from = \Illuminate\Support\Carbon::parse($asg->assigned_from)->format('d-M-Y');
        $to = $asg->assigned_to ? \Illuminate\Support\Carbon::parse($asg->assigned_to)->format('d-M-Y') : 'Present';
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td><strong>{{ $asg->vehicle_number }}</strong></td>
            <td>{{ $asg->project_name ?: 'Unassigned' }}</td>
            <td>{{ $drvName !== '' ? $drvName : '-' }}</td>
            <td>{{ $from }} &rarr; {{ $to }}</td>
            <td style="text-align: center;">
                @if($asg->status === \App\Models\VhAssignment::STATUS_ACTIVE)
                <span style="color: #065f46; font-weight: bold;">Active</span>
                @else
                <span style="color: #475569; font-weight: bold;">Completed</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No assignments found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection