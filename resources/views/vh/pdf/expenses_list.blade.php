@extends('pdf.master_layout')

@section('title', 'Vehicle Expenses Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Vehicle Expenses &amp; Service &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="6%" style="text-align: center;">#</th>
            <th width="14%">Date</th>
            <th width="18%">Vehicle</th>
            <th width="22%">Category</th>
            <th width="22%">Vendor / Site</th>
            <th width="18%" style="text-align: right;">Amount</th>
        </tr>
    </thead>
    <tbody>
        @forelse($expenses as $index => $exp)
        @php
        $catLabel = \App\Models\VhExpense::CATEGORIES[$exp->category] ?? ucfirst((string) $exp->category);
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>{{ \Illuminate\Support\Carbon::parse($exp->expense_date)->format('d-M-Y') }}</td>
            <td><strong>{{ $exp->vehicle_number }}</strong></td>
            <td>{{ $catLabel }}</td>
            <td>
                {{ $exp->vendor_name ?: '-' }}
                @if($exp->project_name)
                <br><span style="font-size: 11px; color: #475569;">{{ $exp->project_name }}</span>
                @endif
            </td>
            <td style="text-align: right; font-weight: bold;">&#8377;{{ number_format((float) $exp->amount, 2) }}</td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No expenses found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection