@extends('pdf.master_layout')

@section('title', 'Vehicles List Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Vehicles List &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="6%" style="text-align: center;">#</th>
            <th width="22%">Vehicle / Type</th>
            <th width="20%">Ownership &amp; Rate</th>
            <th width="16%">Meter (KM / HRS)</th>
            <th width="22%">Site / Driver</th>
            <th width="12%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($vehicles as $index => $vehicle)
        @php
        $unit = $vehicle->meter_type === \App\Models\VhVehicle::METER_HRS ? 'HRS' : 'KM';
        $isRented = $vehicle->ownership_type === \App\Models\VhVehicle::OWNERSHIP_RENTED;
        $driverName = trim(($vehicle->driver_first_name ?? '') . ' ' . ($vehicle->driver_last_name ?? ''));
        $siteAndDriver = collect([
        $vehicle->project_name ?: null,
        $driverName !== '' ? $driverName : null,
        ])->filter()->implode(' | ');
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>
                <strong>{{ $vehicle->vehicle_number }}</strong><br>
                <span style="color: #475569; font-size: 11px;">
                    {{ $vehicle->vehicle_type }}{{ $vehicle->make_model ? ' - ' . $vehicle->make_model : '' }}
                </span>
            </td>
            <td>
                @if($isRented)
                <span style="color: #0369a1; font-weight: bold;">Rented</span>
                @if($vehicle->rent_amount !== null)
                <br><span style="font-size: 11px;">&#8377;{{ number_format((float) $vehicle->rent_amount, 0) }}{{ $vehicle->rent_cycle ? '/' . $vehicle->rent_cycle : '' }}</span>
                @endif
                @else
                <span style="color: #1d3557; font-weight: bold;">Owned</span>
                @endif
            </td>
            <td>{{ number_format((float) $vehicle->current_meter, 1) }} {{ $unit }}</td>
            <td>{{ $siteAndDriver ?: '-' }}</td>
            <td style="text-align: center;">
                @if((int) $vehicle->status === 1)
                <span style="color: #065f46; font-weight: bold;">Active</span>
                @else
                <span style="color: #991b1b; font-weight: bold;">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No vehicles found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection