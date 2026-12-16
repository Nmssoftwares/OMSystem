@extends('pdf.master_layout')

@section('title', 'Running & Fuel Logs Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Running &amp; Fuel Logs &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="6%" style="text-align: center;">#</th>
            <th width="14%">Date</th>
            <th width="18%">Vehicle</th>
            <th width="22%">Start &rarr; End (Run)</th>
            <th width="20%">Fuel (Qty / Cost)</th>
            <th width="22%">Project Site</th>
        </tr>
    </thead>
    <tbody>
        @forelse($logs as $index => $log)
        @php
        $unit = $log->meter_type === \App\Models\VhVehicle::METER_HRS ? 'HRS' : 'KM';
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>{{ \Illuminate\Support\Carbon::parse($log->log_date)->format('d-M-Y') }}</td>
            <td><strong>{{ $log->vehicle_number }}</strong></td>
            <td>
                {{ number_format((float) $log->start_meter, 1) }} &rarr; {{ number_format((float) $log->end_meter, 1) }}<br>
                <span style="font-size: 11px; font-weight: bold;">Run: {{ number_format((float) $log->meter_run, 1) }} {{ $unit }}</span>
            </td>
            <td>
                {{ $log->fuel_liters !== null ? number_format((float) $log->fuel_liters, 2) . ' L' : '-' }}
                {{ $log->fuel_type ? ' (' . $log->fuel_type . ')' : '' }}<br>
                <span style="font-size: 11px; font-weight: bold;">&#8377;{{ number_format((float) $log->fuel_amount, 2) }}</span>
            </td>
            <td>{{ $log->project_name ?: '-' }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No logs found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection