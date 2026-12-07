@extends('pdf.master_layout')

@section('title', 'Monthly Attendance Sheet - ' . $monthLabel)

@section('content')
<style>
    .at-pdf-header {
        background-color: #1d3557;
        color: #ffffff;
        padding: 10px 14px;
        border-radius: 5px;
        margin-bottom: 10px;
    }
    .at-pdf-header-table {
        width: 100%;
        border-collapse: collapse;
    }
    .at-pdf-header-table td {
        border: none;
        padding: 0;
        vertical-align: middle;
    }
    .at-pdf-title {
        font-size: 13px;
        font-weight: bold;
        color: #ffffff;
        margin: 0 0 2px 0;
    }
    .at-pdf-sub {
        font-size: 9px;
        color: #cbd5e1;
        margin: 0;
    }
    .at-pdf-badge {
        display: inline-block;
        background-color: #2b4c7e;
        border: 1px solid #4a6fa5;
        color: #ffffff;
        padding: 4px 10px;
        border-radius: 4px;
        font-size: 9.5px;
        font-weight: bold;
    }
    .at-pdf-legend {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
        padding: 6px 8px;
        margin-bottom: 10px;
        font-size: 8px;
        color: #334155;
    }
    .at-legend-chip {
        display: inline-block;
        padding: 2px 5px;
        border-radius: 3px;
        font-weight: bold;
        margin-right: 4px;
        margin-bottom: 2px;
    }
    .at-monthly-pdf-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 7.5px;
    }
    .at-monthly-pdf-table th {
        background-color: #f1f5f9;
        color: #1e293b;
        border: 1px solid #cbd5e1;
        padding: 4px 2px;
        font-weight: bold;
        text-align: center;
    }
    .at-monthly-pdf-table td {
        border: 1px solid #e2e8f0;
        padding: 3px 2px;
        text-align: center;
        vertical-align: middle;
    }
    .at-monthly-pdf-table tbody tr:nth-child(even) {
        background-color: #fafbfc;
    }
    .cell-p {
        background-color: #dcfce7;
        color: #166534;
        font-weight: bold;
    }
    .cell-hd {
        background-color: #fef3c7;
        color: #92400e;
        font-weight: bold;
    }
    .cell-a {
        background-color: #fee2e2;
        color: #991b1b;
        font-weight: bold;
    }
    .cell-ot {
        background-color: #dbeafe;
        color: #1e40af;
        font-weight: bold;
    }
    .cell-empty {
        color: #94a3b8;
    }
    .at-total-col {
        background-color: #f1f5f9;
        font-weight: bold;
        color: #15803d;
    }
    .at-tfoot-row td {
        background-color: #f1f5f9;
        border-top: 2px solid #94a3b8;
        font-weight: bold;
        padding: 5px 4px;
        font-size: 8.5px;
    }
</style>

<!-- Header Banner -->
<div class="at-pdf-header">
    <table class="at-pdf-header-table">
        <tr>
            <td>
                <div class="at-pdf-title">Monthly Attendance Sheet &mdash; {{ $monthLabel }}</div>
                <div class="at-pdf-sub">Total Workers: {{ $users->count() }}</div>
            </td>
            <td style="text-align: right;">
                <span class="at-pdf-badge">{{ $monthLabel }}</span>
            </td>
        </tr>
    </table>
</div>

<!-- Status Guide -->
<div class="at-pdf-legend">
    <strong style="margin-right: 6px;">Status Guide:</strong>
    @foreach($statusMeta as $code => $meta)
        @php
            $codeInt = (int) $code;
            $chipClass = match($codeInt) {
                1 => 'cell-p',
                2 => 'cell-hd',
                0 => 'cell-a',
                default => 'cell-ot',
            };
        @endphp
        <span class="at-legend-chip {{ $chipClass }}">
            {{ $shortCodes[$code] ?? $code }} = {{ $meta['label'] }} ({{ number_format((float) $meta['units'], 1) }})
        </span>
    @endforeach
</div>

@php
    $grandTotal = 0.0;
@endphp

<!-- Calendar Table -->
<table class="report-table at-monthly-pdf-table">
    <thead>
        <tr>
            <th width="16%" style="text-align: left; padding-left: 5px;">Worker Name</th>
            @for($d = 1; $d <= $daysInMonth; $d++)
                <th>{{ $d }}</th>
            @endfor
            <th width="6%">Total Days</th>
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
                <td style="text-align: left; padding: 3px 5px; background-color: #ffffff;">
                    <strong>{{ $fullName ?: 'N/A' }}</strong>{{ $isAdmin ? ' [Admin]' : '' }}
                    @if($user->employee_code)
                        <br><span style="color: #64748b; font-size: 6.5px;">{{ $user->employee_code }}</span>
                    @endif
                </td>

                @for($d = 1; $d <= $daysInMonth; $d++)
                    @php
                        $cell = $matrix[$uid][$d] ?? null;
                        $cellClass = 'cell-empty';
                        $cellText = '-';

                        if ($cell) {
                            $c = (int) $cell['code'];
                            $cellText = $shortCodes[$cell['code']] ?? $cell['code'];
                            $cellClass = match($c) {
                                1 => 'cell-p',
                                2 => 'cell-hd',
                                0 => 'cell-a',
                                default => 'cell-ot',
                            };
                        }
                    @endphp
                    <td class="{{ $cellClass }}">{{ $cellText }}</td>
                @endfor

                <td class="at-total-col">
                    {{ number_format($totalUnits, 1) }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ $daysInMonth + 2 }}" style="text-align: center; color: #64748b; padding: 15px;">
                    No active workers found for {{ $monthLabel }}.
                </td>
            </tr>
        @endforelse
    </tbody>
    @if($users->count() > 0)
        <tfoot>
            <tr class="at-tfoot-row">
                <td colspan="{{ $daysInMonth + 1 }}" style="text-align: right; color: #1d3557; padding-right: 8px;">
                    Grand Total Days:
                </td>
                <td style="text-align: center; color: #15803d;">
                    {{ number_format($grandTotal, 1) }}
                </td>
            </tr>
        </tfoot>
    @endif
</table>
@endsection