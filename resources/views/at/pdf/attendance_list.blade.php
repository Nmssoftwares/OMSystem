<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Attendance Sheet - {{ $date }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #222;
        }

        .header {
            text-align: center;
            margin-bottom: 16px;
            border-bottom: 1px solid #ccc;
            padding-bottom: 8px;
        }

        .header h2 {
            margin: 0;
            font-size: 18px;
        }

        .header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #555;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 6px 8px;
            text-align: left;
        }

        th {
            background-color: #f2f4f7;
            font-weight: bold;
        }

        .text-center {
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="header">
        <h2>{{ $company_name }}</h2>
        <p>Daily Attendance Sheet &mdash; Date: <strong>{{ \Carbon\Carbon::parse($date)->format('d-M-Y') }}</strong></p>
    </div>

    <table>
        <thead>
            <tr>
                <th width="6%" class="text-center">#</th>
                <th width="16%">Emp Code</th>
                <th width="28%">Employee / Labour</th>
                <th width="18%">Designation</th>
                <th width="16%">Status</th>
                <th width="8%" class="text-center">Units</th>
                <th width="8%">Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $index => $row)
            @php
            $code = is_null($row->attendance_code) ? 1 : (int) $row->attendance_code;
            $label = $statusMeta[$code]['label'] ?? 'Not Marked';
            $units = is_null($row->day_units) ? 1.0 : (float) $row->day_units;
            $fullName = trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? ''));
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $row->employee_code ?? '-' }}</td>
                <td>{{ $fullName ?: 'N/A' }}</td>
                <td>{{ $row->designation ?? '-' }}</td>
                <td>{{ is_null($row->attendance_code) ? 'Not Marked' : $label }}</td>
                <td class="text-center">{{ is_null($row->attendance_code) ? '-' : number_format($units, 1) }}</td>
                <td>{{ $row->remarks ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>

</html>