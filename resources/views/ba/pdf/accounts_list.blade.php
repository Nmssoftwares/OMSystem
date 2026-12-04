@extends('pdf.master_layout')

@section('title', 'Daily Attendance Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 6px; text-transform: uppercase; font-size: 14px;">
    Daily Attendance Report &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>
<p style="color: #555; font-size: 11px; margin-top: 0; margin-bottom: 14px;">
    <strong>Attendance Date:</strong> {{ \Carbon\Carbon::parse($date)->format('d-M-Y') }}
</p>

<table class="report-table">
    <thead>
        <tr>
            <th width="6%" style="text-align: center;">#</th>
            <th width="34%">Employee / User</th>
            <th width="18%">Designation</th>
            <th width="16%">Status</th>
            <th width="10%" style="text-align: center;">Day Units</th>
            <th width="16%">Remarks</th>
        </tr>
    </thead>
    <tbody>
        @php
        $totalUnits = 0;
        @endphp

        @forelse($records as $index => $row)
        @php
        $code = (int) $row->attendance_code;
        $label = $statusMeta[$code]['label'] ?? 'Unknown';
        $units = (float) ($row->day_units ?? 0);
        $totalUnits += $units;
        $fullName = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
        $isAdmin = isset($row->emp_role) && (int) $row->emp_role === 2;
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>
                <strong>{{ $fullName ?: 'N/A' }}</strong>
                @if($isAdmin)
                <br><span style="color: #334e68; font-size: 10px; font-weight: bold;">Admin</span>
                @endif
                @if(!empty($row->employee_code))
                <br><span style="color: #666; font-size: 10px;">Code: {{ $row->employee_code }}</span>
                @endif
            </td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $row->designation ?: '-' }}</span>
            </td>
            <td>
                <strong>{{ $label }}</strong>
            </td>
            <td style="text-align: center;">
                <span style="color: #065f46; font-weight: bold;">{{ number_format($units, 1) }}</span>
            </td>
            <td>
                <span style="color: #555; font-size: 10px;">{{ $row->remarks ?: '-' }}</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">
                No attendance records found for {{ \Carbon\Carbon::parse($date)->format('d-M-Y') }}.
            </td>
        </tr>
        @endforelse
    </tbody>
    @if($records->count() > 0)
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right; font-weight: bold; color: #334e68;">
                Total Day Units ({{ $records->count() }} {{ $records->count() === 1 ? 'Entry' : 'Entries' }}):
            </td>
            <td style="text-align: center; font-weight: bold; color: #065f46;">
                {{ number_format($totalUnits, 1) }}
            </td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection