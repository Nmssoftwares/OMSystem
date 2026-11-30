@extends('pdf.master_layout')

@section('title', 'Transaction Types & Salary Deduction Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">Transaction Types & Salary Deduction Report</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="8%">#</th>
            <th width="42%">Type Name</th>
            <th width="25%" style="text-align: center;">Deduct From Salary</th>
            <th width="25%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($types as $index => $type)
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                <strong>{{ $type->type_name }}</strong>
            </td>
            <td style="text-align: center;">
                @if((int) $type->is_deduct_from_salary === 1)
                <span style="color: #065f46; font-weight: bold;">Yes (Deduct)</span>
                @else
                <span style="color: #666;">No (Do Not Deduct)</span>
                @endif
            </td>
            <td style="text-align: center;">
                @if((int) $type->status === 1)
                <span style="color: #065f46; font-weight: bold;">Active</span>
                @else
                <span style="color: #b91c1c;">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="4" style="text-align: center; color: #777; padding: 20px;">No transaction types found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection