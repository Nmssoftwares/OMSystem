@extends('pdf.master_layout')

@section('title', $role_title)

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">{{ $role_title }}</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="27%">User Name &amp; Email</th>
            <th width="20%">Company</th>
            <th width="14%">Contact No</th>
            <th width="11%" style="text-align: right;">Daily Wage</th>
            <th width="15%" style="text-align: right;">Settled Amount</th>
            <th width="9%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($users as $index => $user)
        @php
        $name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->name ?? 'N/A');
        $settledAmount = $user->settled_amount ?? null;
        $settledType = (int) ($user->settled_adjustment_type ?? 1);
        $settledLabel = $settledType === 2 ? 'Debit (-)' : 'Credit (+)';
        $settledColor = $settledType === 2 ? '#991b1b' : '#1d4ed8';
        @endphp
        <tr>
            <td>{{ $index + 1 }}</td>
            <td>
                <strong>{{ $name }}</strong>
                <br><span style="color: #666; font-size: 10px;">{{ $user->email }}</span>
            </td>
            <td>{{ $user->company ? $user->company->company_name : 'N/A' }}</td>
            <td>{{ $user->phone ?? '-' }}</td>
            <td style="text-align: right; color: #065f46; font-weight: bold;">
                 {{ number_format((float) ($user->current_wage ?? 0), 0) }}
            </td>
            <td style="text-align: right;">
                @if($settledAmount !== null)
                <strong style="color: #111827;"> {{ number_format((float) $settledAmount, 2) }}</strong>
                <br><span style="color: {{ $settledColor }}; font-size: 9px; font-weight: bold;">{{ $settledLabel }}</span>
                @else
                <span style="color: #777;">—</span>
                @endif
            </td>
            <td style="text-align: center;">
                @if((int)$user->status === 1)
                <span style="color: #065f46; font-weight: bold;">Active</span>
                @else
                <span style="color: #991b1b; font-weight: bold;">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align: center; color: #777; padding: 20px;">No records found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection