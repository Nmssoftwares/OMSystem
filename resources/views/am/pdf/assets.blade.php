@extends('pdf.master_layout')

@section('title', 'Assets & Machines Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 6px; text-transform: uppercase; font-size: 14px;">
    Assets &amp; Machines Report &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>
<p style="color: #555; font-size: 11px; margin-top: 0; margin-bottom: 14px;">
    <strong>Generated Date:</strong> {{ now()->format('d-M-Y H:i') }}
</p>

<table class="report-table">
    <thead>
        <tr>
            <th width="5%" style="text-align: center;">#</th>
            <th width="13%">Code</th>
            <th width="24%">Asset / Machine</th>
            <th width="14%">Category</th>
            <th width="8%" style="text-align: center;">Total</th>
            <th width="9%" style="text-align: center;">Available</th>
            <th width="11%" style="text-align: center;">Issued / Repair</th>
            <th width="10%" style="text-align: right;">Cost (&#8377;)</th>
            <th width="11%" style="text-align: center;">Condition</th>
        </tr>
    </thead>
    <tbody>
        @php
        $totalStock = 0;
        $totalAvail = 0;
        $totalOutOrRepair = 0;
        $totalCost = 0.0;
        @endphp

        @forelse($assets ?? [] as $index =>$asset)
        @php
        $qtyTotal = (int) ($asset->total_qty ?? 0);
        $qtyAvail = (int) ($asset->available_qty ?? 0);
        $qtyIssued = (int) ($asset->issued_qty ?? 0);
        $qtyRepairDamaged = (int) ($asset->needs_repair_qty ?? 0) + (int) ($asset->damaged_qty ?? 0) + (int) ($asset->in_repair_qty ?? 0);
        $costVal = $asset->purchase_cost !== null ? (float) $asset->purchase_cost : 0.0;

        $totalStock +=$qtyTotal;
        $totalAvail +=$qtyAvail;
        $totalOutOrRepair += ($qtyIssued +$qtyRepairDamaged);
        $totalCost +=$costVal;
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $asset->asset_code ?: '-' }}</span>
            </td>
            <td>
                <strong>{{ $asset->asset_name }}</strong>
                @if($asset->serial_number)
                <br><span style="font-size: 10px; color: #555;">Serial: {{ $asset->serial_number }}</span>
                @endif
                @if(!empty($asset->notes))
                <br><span style="color: #666; font-size: 10px;">{{ $asset->notes }}</span>
                @endif
            </td>
            <td>
                <span style="color: #444; font-size: 11px;">{{ $asset->category ?: '-' }}</span>
            </td>
            <td style="text-align: center;">
                <strong>{{ $qtyTotal }}</strong>
            </td>
            <td style="text-align: center;">
                <span style="color: #065f46; font-weight: bold;">{{ $qtyAvail }}</span>
            </td>
            <td style="text-align: center; font-size: 10px;">
                <div>Issued: <strong>{{ $qtyIssued }}</strong></div>
                <div>Repair/Dmg: <strong>{{ $qtyRepairDamaged }}</strong></div>
            </td>
            <td style="text-align: right;">
                {{ $asset->purchase_cost !== null ? number_format($costVal, 2) : '-' }}
            </td>
            <td style="text-align: center;">
                <strong>{{ \App\Models\AmAsset::CONDITION_LABELS[$asset->condition_status ?? 'active'] ?? ucfirst((string) $asset->condition_status) }}</strong>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" style="text-align: center; color: #777; padding: 20px;">
                No assets found.
            </td>
        </tr>
        @endforelse
    </tbody>
    @if(($assets ?? collect())->count() > 0)
    <tfoot>
        <tr>
            <td colspan="4" style="text-align: right; font-weight: bold; color: #334e68;">
                Total ({{ $assets->count() }} {{$assets->count() === 1 ? 'Asset' : 'Assets' }}):
            </td>
            <td style="text-align: center; font-weight: bold; color: #334e68;">
                {{ $totalStock }}
            </td>
            <td style="text-align: center; font-weight: bold; color: #065f46;">
                {{ $totalAvail }}
            </td>
            <td style="text-align: center; font-weight: bold; color: #334e68;">
                {{ $totalOutOrRepair }}
            </td>
            <td style="text-align: right; font-weight: bold; color: #334e68;">
                &#8377;{{ number_format($totalCost, 2) }}
            </td>
            <td></td>
        </tr>
    </tfoot>
    @endif
</table>
@endsection