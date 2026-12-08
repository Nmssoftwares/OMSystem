@extends('pdf.master_layout')

@section('title', 'Asset Assignments Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 6px; text-transform: uppercase; font-size: 14px;">
    Asset Assignments Report &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>
<p style="color: #555; font-size: 11px; margin-top: 0; margin-bottom: 14px;">
    <strong>Generated Date:</strong> {{ now()->format('d-M-Y H:i') }}
</p>

<table class="report-table">
    <thead>
        <tr>
            <th width="5%" style="text-align: center;">#</th>
            <th width="20%">Asset / Machine</th>
            <th width="18%">Worker / Mason</th>
            <th width="15%">Project / Site</th>
            <th width="12%">Issue Date</th>
            <th width="8%" style="text-align: center;">Issued</th>
            <th width="7%" style="text-align: center;">Returned</th>
            <th width="9%" style="text-align: center;">Damaged / Lost</th>
            <th width="6%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @php
        $totalIssued = 0;
        $totalReturned = 0;
        $totalDmgLost = 0;
        @endphp

        @forelse($assignments ?? [] as $index => $item)
        @php
        $holder = $item->user ? trim(($item->user->first_name ?? '') . ' ' . ($item->user->last_name ?? '')) : 'N/A';
        $issuedQty = (int) ($item->issued_qty ?? 0);
        $retQty = (int) ($item->returned_qty ?? 0);
        $dmgLostQty = (int) ($item->damaged_qty ?? 0) + (int) ($item->lost_qty ?? 0);
        $totalIssued += $issuedQty;
        $totalReturned += $retQty;
        $totalDmgLost += $dmgLostQty;
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>
                <strong>{{ $item->asset->asset_name ?? 'N/A' }}</strong>
                @if($item->asset?->serial_number)
                <br><span style="font-size: 10px; color: #555;">Serial: {{ $item->asset->serial_number }}</span>
                @endif
                @if(!empty($item->asset->asset_code))
                <br><span style="color: #666; font-size: 10px;">Code: {{ $item->asset->asset_code }}</span>
                @endif
            </td>
            <td>
                <strong>{{ $holder }}</strong>
                @if(!empty($item->user->designation))
                <br><span style="color: #555; font-size: 10px;">{{ $item->user->designation }}</span>
                @endif
                @if(!empty($item->user->employee_code))
                <br><span style="color: #666; font-size: 10px;">Code: {{ $item->user->employee_code }}</span>
                @endif
            </td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $item->project->project_name ?? 'General' }}</span>
            </td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $item->issue_date ? $item->issue_date->format('d-M-Y') : '-' }}</span>
            </td>
            <td style="text-align: center;">
                <strong>{{ $issuedQty }}</strong>
            </td>
            <td style="text-align: center;">
                <span style="color: #065f46; font-weight: bold;">{{ $retQty }}</span>
            </td>
            <td style="text-align: center;">
                <span style="color: #991b1b; font-weight: bold;">{{ $dmgLostQty }}</span>
            </td>
            <td style="text-align: center;">
                <span style="font-size: 10px; font-weight: bold;">{{ \App\Models\AmAssetAssignment::STATUS_META[$item->status]['label'] ?? ucwords(str_replace('_', ' ', (string) $item->status)) }}</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" style="text-align: center; color: #777; padding: 20px;">
                No assignment records found.
            </td>
        </tr>
        @endforelse
    </tbody>
    @if(($assignments ?? collect())->count() > 0)
    <tfoot>
        <tr>
            <td colspan="5" style="text-align: right; font-weight: bold; color: #334e68;">
                Total ({{ $assignments->count() }} {{ $assignments->count() === 1 ? 'Entry' : 'Entries' }}):
            </td>
            <td style="text-align: center; font-weight: bold; color: #334e68;">
                {{ $totalIssued }}
            </td>
            <td style="text-align: center; font-weight: bold; color: #065f46;">
                {{ $totalReturned }}
            </td>
            <td style="text-align: center; font-weight: bold; color: #991b1b;">
                {{ $totalDmgLost }}
            </td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection