<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Daily Attendance Sheet - {{ $date }}</title>
    <style>
        @page {
            margin: 22px 24px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        .header-box {
            background-color: #1d3557;
            color: #ffffff;
            padding: 14px 18px;
            border-radius: 6px;
            margin-bottom: 14px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            border: none;
            padding: 0;
            vertical-align: middle;
        }

        .company-name {
            font-size: 17px;
            font-weight: bold;
            margin: 0 0 3px 0;
            color: #ffffff;
        }

        .report-subtitle {
            font-size: 11px;
            color: #cbd5e1;
            margin: 0;
        }

        .date-badge {
            display: inline-block;
            background-color: #2b4c7e;
            border: 1px solid #4a6fa5;
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }

        .summary-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }

        .summary-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 8px 6px;
            text-align: center;
        }

        .summary-label {
            font-size: 9px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .summary-value {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
        }

        .val-green { color: #15803d; }
        .val-amber { color: #b45309; }
        .val-red { color: #b91c1c; }
        .val-blue { color: #1d4ed8; }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 10px;
            text-transform: uppercase;
            font-weight: bold;
            border: 1px solid #cbd5e1;
            padding: 8px 7px;
            text-align: left;
        }

        .data-table td {
            border: 1px solid #e2e8f0;
            padding: 7px;
            vertical-align: middle;
            color: #1e293b;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #fafbfc;
        }

        .text-center {
            text-align: center !important;
        }

        .text-right {
            text-align: right !important;
        }

        .fw-bold {
            font-weight: bold;
        }

        .text-muted {
            color: #64748b;
        }

        .status-pill {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9.5px;
            font-weight: bold;
        }

        .pill-present {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .pill-half {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .pill-absent {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .pill-ot {
            background-color: #dbeafe;
            color: #1e40af;
            border: 1px solid #bfdbfe;
        }

        .pill-unmarked {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .tfoot-row td {
            background-color: #f1f5f9;
            font-weight: bold;
            border-top: 2px solid #94a3b8;
            color: #0f172a;
        }

        .footer-note {
            margin-top: 14px;
            font-size: 9.5px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
        }
    </style>
</head>

<body>
    @php
        $totalWorkers = count($records);
        $presentCount = 0;
        $halfCount = 0;
        $absentCount = 0;
        $otCount = 0;
        $grandTotalDays = 0.0;

        foreach ($records as $r) {
            if (!is_null($r->attendance_code)) {
                $c = (int) $r->attendance_code;
                if ($c === 1) {
                    $presentCount++;
                } elseif ($c === 2) {
                    $halfCount++;
                } elseif ($c === 0) {
                    $absentCount++;
                } elseif ($c >= 3) {
                    $otCount++;
                }
                $grandTotalDays += (float) ($r->day_units ?? 0);
            }
        }
    @endphp

    <!-- Top Header -->
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td>
                    <div class="company-name">{{ $company_name }}</div>
                    <div class="report-subtitle">Daily Attendance Sheet</div>
                </td>
                <td class="text-right">
                    <span class="date-badge">
                        Date: {{ \Carbon\Carbon::parse($date)->format('d M Y') }}
                    </span>
                </td>
            </tr>
        </table>
    </div>

    <!-- Quick Summary Strip -->
    <table class="summary-table">
        <tr>
            <td class="summary-card" width="16.6%">
                <div class="summary-label">Total Workers</div>
                <div class="summary-value">{{ $totalWorkers }}</div>
            </td>
            <td class="summary-card" width="16.6%">
                <div class="summary-label">Present</div>
                <div class="summary-value val-green">{{ $presentCount }}</div>
            </td>
            <td class="summary-card" width="16.6%">
                <div class="summary-label">Half Day</div>
                <div class="summary-value val-amber">{{ $halfCount }}</div>
            </td>
            <td class="summary-card" width="16.6%">
                <div class="summary-label">Absent</div>
                <div class="summary-value val-red">{{ $absentCount }}</div>
            </td>
            <td class="summary-card" width="16.6%">
                <div class="summary-label">Overtime</div>
                <div class="summary-value val-blue">{{ $otCount }}</div>
            </td>
            <td class="summary-card" width="17%">
                <div class="summary-label">Total Days</div>
                <div class="summary-value">{{ number_format($grandTotalDays, 1) }}</div>
            </td>
        </tr>
    </table>

    <!-- Attendance Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th width="6%" class="text-center">#</th>
                <th width="13%">Code</th>
                <th width="26%">Worker Name</th>
                <th width="17%">Role / Job</th>
                <th width="16%" class="text-center">Status</th>
                <th width="8%" class="text-center">Days</th>
                <th width="14%">Note</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $index => $row)
                @php
                    $isUnmarked = is_null($row->attendance_code);
                    $code = $isUnmarked ? null : (int) $row->attendance_code;
                    $label = $isUnmarked ? 'Not Marked' : ($statusMeta[$code]['label'] ?? 'Not Marked');
                    $units = is_null($row->day_units) ? 0.0 : (float) $row->day_units;
                    $fullName = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));

                    if ($isUnmarked) {
                        $pillClass = 'pill-unmarked';
                    } elseif ($code === 1) {
                        $pillClass = 'pill-present';
                    } elseif ($code === 2) {
                        $pillClass = 'pill-half';
                    } elseif ($code === 0) {
                        $pillClass = 'pill-absent';
                    } else {
                        $pillClass = 'pill-ot';
                    }
                @endphp
                <tr>
                    <td class="text-center text-muted">{{ $index + 1 }}</td>
                    <td>{{ $row->employee_code ?? '-' }}</td>
                    <td class="fw-bold">{{ $fullName ?: 'N/A' }}</td>
                    <td class="text-muted">{{ $row->designation ?? '-' }}</td>
                    <td class="text-center">
                        <span class="status-pill {{ $pillClass }}">{{ $label }}</span>
                    </td>
                    <td class="text-center fw-bold">
                        {{ $isUnmarked ? '-' : number_format($units, 1) }}
                    </td>
                    <td class="text-muted">{{ $row->remarks ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center text-muted" style="padding: 18px;">
                        No attendance records found for this date.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if($totalWorkers > 0)
            <tfoot>
                <tr class="tfoot-row">
                    <td colspan="5" class="text-right">Total Work Days</td>
                    <td class="text-center">{{ number_format($grandTotalDays, 1) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        @endif
    </table>

    <!-- Footer -->
    <div class="footer-note">
        <table class="header-table">
            <tr>
                <td>Generated by OMSystem &mdash; Attendance</td>
                <td class="text-right">Printed on: {{ now()->format('d M Y, h:i A') }}</td>
            </tr>
        </table>
    </div>
</body>

</html>