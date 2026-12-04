@extends('pdf.master_layout')

@section('title', 'Monthly Attendance Report - ' . $monthLabel)

@section('content')
<h3 style="color: #334e68; margin-bottom: 6px; text-transform: uppercase; font-size: 13px;">
    Monthly Attendance Calendar &mdash; {{ $monthLabel }}
</h3>
<p style="color: #555; font-size: 9px; margin-top: 0; margin-bottom: 10px;">
    <strong>Legend:</strong>
    @foreach($statusMeta as $code => $meta)
    {{ $shortCodes[$code] ?? $code }} = {{ $meta['label'] }} ({{ number_format((float) $meta['units'], 1) }}){{ !$loop->last ? ' | ' : '' }}
    @endforeach
</p>

@php
$grandTotal = 0.0;
@endphp

<table class="report-table" style="font-size: 8px;">
    <thead>
        <tr>
            <th width="16%">Employee / Worker</th>
            @for($d = 1; $d <= $daysInMonth; $d++)
                <th style="text-align: center; padding: 3px 1px;">{{ $d }}</th>
                @endfor
                <th width="6%" style="text-align: center;">Total</th>
        </tr>
    </thead>
    <tbody>
        @forelse($users as $user)
        @php
        $uid = (int) $user->id;
        $fullName = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
        $isAdmin = (int) $user->role === 2;
        $totalUnits = (float) ($userTotals[$uid] ?? 0.0);
        $grandTotal += $totalUnits;
        @endphp
        <tr>
            <td style="padding: 3px 4px;">
                <strong>{{ $fullName ?: 'N/A' }}</strong>{{ $isAdmin ? ' [Admin]' : '' }}
                @if($user->employee_code)
                <br><span style="color: #666; font-size: 7px;">{{ $user->employee_code }}</span>
                @endif
            </td>
            @for($d = 1; $d <= $daysInMonth; $d++)
                @php
                $cell=$matrix[$uid][$d] ?? null;
                @endphp
                <td style="text-align: center; padding: 3px 1px;">
                {{ $cell ? ($shortCodes[$cell['code']] ?? $cell['code']) : '-' }}
                </td>
                @endfor
                <td style="text-align: center; font-weight: bold; color: #065f46; padding: 3px 2px;">
                    {{ number_format($totalUnits, 1) }}
                </td>
        </tr>
        @empty
        <tr>
            <td colspan="{{ $daysInMonth + 2 }}" style="text-align: center; color: #777; padding: 15px;">
                No active staff records found for {{ $monthLabel }}.
            </td>
        </tr>
        @endforelse
    </tbody>
    @if($users->count() > 0)
    <tfoot>
        <tr>
            <td colspan="{{ $daysInMonth + 1 }}" style="text-align: right; font-weight: bold; color: #334e68;">
                Grand Total Day Units:
            </td>
            <td style="text-align: center; font-weight: bold; color: #065f46;">
                {{ number_format($grandTotal, 1) }}
            </td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection