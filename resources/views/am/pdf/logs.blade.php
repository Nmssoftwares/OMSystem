@extends('pdf.master_layout')

@section('title', 'Asset Audit Logs Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 6px; text-transform: uppercase; font-size: 14px;">
    Asset Audit Logs &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>
<p style="color: #555; font-size: 11px; margin-top: 0; margin-bottom: 14px;">
    <strong>Generated Date:</strong> {{ now()->format('d-M-Y H:i') }}
</p>

<table class="report-table">
    <thead>
        <tr>
            <th width="5%" style="text-align: center;">#</th>
            <th width="19%">Asset / Machine</th>
            <th width="11%" style="text-align: center;">Action</th>
            <th width="7%" style="text-align: center;">Quantity</th>
            <th width="15%">Worker / Mason</th>
            <th width="13%">Project / Site</th>
            <th width="15%">Note</th>
            <th width="15%">Date &amp; Time</th>
        </tr>
    </thead>
    <tbody>
        @php
        $totalQty = 0;
        @endphp

        @forelse($logs ?? [] as $index => $log)
        @php
        $holder = $log->user ? trim(($log->user->first_name ?? '') . ' ' . ($log->user->last_name ?? '')) : '-';
        $qtyVal = (int) ($log->qty ?? 0);
        $totalQty += $qtyVal;
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>
                <strong>{{ $log->asset->asset_name ?? 'N/A' }}</strong>
                @if(!empty($log->asset->serial_number))
                <br><span style="font-size: 10px; color: #555;">Serial: {{ $log->asset->serial_number }}</span>
                @endif
                @if(!empty($log->asset->asset_code))
                <br><span style="color: #666; font-size: 10px;">Code: {{ $log->asset->asset_code }}</span>
                @endif
            </td>
            <td style="text-align: center;">
                <strong>{{ \App\Models\AmAssetLog::ACTION_LABELS[$log->action_type] ?? $log->action_type }}</strong>
            </td>
            <td style="text-align: center;">
                <span style="color: #065f46; font-weight: bold;">{{ $qtyVal }}</span>
            </td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $holder }}</span>
            </td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $log->project->project_name ?? '-' }}</span>
            </td>
            <td>
                <span style="color: #555; font-size: 10px;">{{ $log->condition_note ?: '-' }}</span>
            </td>
            <td>
                <span style="color: #555; font-size: 10px;">{{ $log->occurred_on?->format('d-M-Y') ?? $log->created_at?->format('d-M-Y h:i A') ?? '-' }}</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="8" style="text-align: center; color: #777; padding: 20px;">
                No history logs found.
            </td>
        </tr>
        @endforelse
    </tbody>
    @if(($logs ?? collect())->count() > 0)
    <tfoot>
        <tr>
            <td colspan="3" style="text-align: right; font-weight: bold; color: #334e68;">
                Total Quantity ({{ $logs->count() }} {{ $logs->count() === 1 ? 'Log' : 'Logs' }}):
            </td>
            <td style="text-align: center; font-weight: bold; color: #065f46;">
                {{ $totalQty }}
            </td>
            <td colspan="4"></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection