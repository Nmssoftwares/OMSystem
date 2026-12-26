<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Quotation {{ $quote->quotation_no }}</title>
<style>
    @page { margin: 36pt; }
    body { font: 10pt "DejaVu Sans", sans-serif; color: #203754; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 8px; overflow-wrap: anywhere; }
    .identity { border-bottom: 3px solid #0f2a52; }
    .identity td { vertical-align: middle; }
    .business { font-size: 16pt; color: #0f2a52; }
    .right { text-align: right; }
    .meta { color: #52637b; font-size: 9pt; }
    .caption { margin: 20px 0 12px; }
    .rates th { background: #0f2a52; color: white; }
    .rates td { border-bottom: 1px solid #dce3ec; }
    .rates tr:nth-child(even) td { background: #f4f7fb; }
    tr { page-break-inside: avoid; }
</style>
</head>
<body>
<table class="identity"><tr>
    @if($logo)<td style="width:15%"><img src="{{ $logo }}" style="max-width:75px;max-height:75px" alt=""></td>@endif
    <td>
        <strong class="business">{{ $letterpad->name }}</strong><br>
        @if($letterpad->title)<strong>{{ $letterpad->title }}</strong><br>@endif
        {!! nl2br(e($letterpad->address)) !!}
    </td>
    <td class="right meta" style="width:29%">
        {{ $letterpad->mobile_primary }}
        @if($letterpad->mobile_secondary)<br>{{ $letterpad->mobile_secondary }}@endif
        @if($letterpad->pan_no)<br>PAN {{ $letterpad->pan_no }}@endif
    </td>
</tr></table>
<table class="caption"><tr>
    <td><strong>Quotation · {{ $project->project_name }}</strong><br>{{ $quote->quotation_no }}</td>
    <td class="right"><strong>SR No. #{{ $quote->sr_no }}</strong><br>{{ $quote->quotation_date }}</td>
</tr></table>
<table class="rates">
    <thead><tr><th align="left" width="52%">Category</th><th align="left">Unit</th><th class="right">Price (₹)</th></tr></thead>
    <tbody>
    @forelse($items as $item)
        <tr><td>{{ $item->category ?: $item->custom_category_name }}</td><td>{{ $item->unit }}</td><td class="right">{{ $item->price }}</td></tr>
    @empty
        <tr><td colspan="3">No saved rates.</td></tr>
    @endforelse
    </tbody>
</table>
</body>
</html>
