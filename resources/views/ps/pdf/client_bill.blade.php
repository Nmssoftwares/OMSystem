@php
    $qty = static fn ($value) => $value === null ? '' : rtrim(rtrim(number_format((float) $value, 6, '.', ''), '0'), '.');
    $money = static fn ($value) => '₹'.number_format((float) $value, 2);
@endphp
@if(!empty($asPdf))
<!DOCTYPE html>
<html><head><meta charset="UTF-8">
@endif
<style>
    .ps-invoice { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.45; }
    .ps-invoice table { width: 100%; border-collapse: collapse; font-family: "DejaVu Sans", sans-serif; font-size: 10pt; color: inherit; }
    .ps-invoice th, .ps-invoice td { padding: 6px; vertical-align: top; overflow-wrap: anywhere; }
    .ps-invoice tr { page-break-inside: avoid; }
    .ps-invoice .identity { text-align: center; border-bottom: 3px solid #1d3557; }
    .ps-invoice .identity td { vertical-align: middle; }
    .ps-invoice .business { font-size: 16pt; font-weight: bold; }
    .ps-invoice .caption { font-size: 11pt; font-weight: bold; margin: 16px 0 7px; page-break-after: avoid; }
    .ps-invoice .lines td, .ps-invoice .lines th { border: 1px solid #cbd5e1; text-align: right; }
    .ps-invoice .lines th, .ps-invoice .grand td { background: #1d3557; color: white; font-weight: bold; }
    .ps-invoice .lines .desc { text-align: left; width: 40%; }
    .ps-invoice .lines .section-name { text-align: left; font-weight: bold; }
    @media screen { .ps-invoice { min-width: 640px; font-family: inherit; font-size: .9rem; } }
</style>
@if(!empty($asPdf))
</head><body>
@endif
<div class="ps-invoice">
    <table class="identity">
        <tr>
            <td style="width:18%">
                @if($logo)
                    <img src="{{ $logo }}" alt="Logo" style="max-width:80px;max-height:80px">
                @else
                    <strong class="business">{{ mb_strtoupper(mb_substr($bill->name, 0, 1)) }}</strong>
                @endif
            </td>
            <td>
                <div class="business">{{ $bill->name }}</div>
                <strong>{{ $bill->title }}</strong><br>{!! nl2br(e($bill->address)) !!}
            </td>
            <td style="width:26%;text-align:right;font-size:9pt">
                {{ $bill->mobile_primary }}
                @if($bill->mobile_secondary)<br>{{ $bill->mobile_secondary }}@endif
                @if($bill->pan_no)<br>PAN: {{ $bill->pan_no }}@endif
            </td>
        </tr>
    </table>
    <div class="caption" style="text-align:center">INVOICE &middot; {{ strtoupper($bill->status) }}</div>
    <table>
        <tr>
            <td><strong>Bill No.</strong> {{ $bill->bill_no ?? '#'.$bill->id }}</td>
            <td style="text-align:right"><strong>Bill Date</strong> {{ $bill->bill_date ? date('d-m-Y', strtotime($bill->bill_date)) : '-' }}</td>
        </tr>
        <tr><td colspan="2"><strong>Project</strong> {{ $bill->project_name }}</td></tr>
        <tr><td colspan="2"><strong>To</strong> {{ $bill->to_name ?? '-' }}<br><strong>Address</strong> {!! nl2br(e($bill->to_address ?? '-')) !!}</td></tr>
    </table>

    <div class="caption">Measurements</div>
    <table class="lines">
        <thead><tr><th class="desc">Description</th><th>Length</th><th>Width</th><th>Nung</th><th>Total</th></tr></thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    @if($item->type === 'measurement')
                        <td class="desc">{{ $item->description }}</td>
                        <td>{{ $qty($item->length) }}</td><td>{{ $qty($item->width) }}</td>
                        <td>{{ $qty($item->nung) }}</td><td>{{ $qty($item->total) }}</td>
                    @else
                        <td class="section-name" colspan="5">
                            @if($item->type === 'category')
                                {{ $item->description ?: 'Untitled category' }} &middot; Rate {{ $money($item->rate) }}
                            @else
                                <em>{{ $item->description }}</em>
                            @endif
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td class="desc" colspan="5">No measurements saved.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="caption">Grand Total Summary</div>
    <table class="lines">
        <thead><tr><th>Sr.</th><th class="desc">Item Description</th><th>Total</th><th>Rate</th><th>Amount</th></tr></thead>
        <tbody>
            @foreach($summary as $row)
                <tr>
                    <td>{{ $loop->iteration }}</td><td class="desc">{{ $row->description ?: 'Untitled category' }}</td>
                    <td>{{ $qty($row->total) }}</td><td>{{ $money($row->rate) }}</td><td>{{ $money($row->amount) }}</td>
                </tr>
            @endforeach
            @foreach($extras as $row)
                <tr>
                    <td>{{ $summary->count() + $loop->iteration }}</td><td class="desc">{{ $row->description ?: 'Extra / Fixed Item' }}</td>
                    <td>{{ $qty($row->qty ?? 1) }}</td><td>{{ $money($row->rate) }}</td><td>{{ $money($row->amount) }}</td>
                </tr>
            @endforeach
            <tr class="grand">
                <td colspan="4">TOTAL AMOUNT</td>
                <td>{{ $bill->total_amount === null ? 'Not saved' : $money($bill->total_amount) }}</td>
            </tr>
        </tbody>
    </table>
</div>
@if(!empty($asPdf))
</body></html>
@endif
