@extends('pdf.master_layout')

@section('title', 'Company Bank Accounts Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">Company Bank Accounts Report</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="22%">Bank & Branch</th>
            <th width="25%">Account Details</th>
            <th width="14%">Opening Bal</th>
            <th width="15%">Current Bal</th>
            <th width="10%">Status</th>
            <th width="14%" style="text-align: center;">Notes</th>
        </tr>
    </thead>
    <tbody>
        @forelse($accounts as $index => $acc)
        <tr>
            <td>
                <strong>{{ $acc->bank_name }}</strong>
                @if($acc->is_default)
                <br><span style="color: #334e68; font-size: 10px; font-weight: bold;">Default Account</span>
                @endif
                @if($acc->branch_name)
                <br><span style="color: #666; font-size: 10px;">Branch: {{ $acc->branch_name }}</span>
                @endif
            </td>
            <td>
                <strong>{{ $acc->account_holder_name }}</strong>
                <br><span style="color: #555; font-size: 10px;">A/C: {{ $acc->account_number }}</span>
                @if($acc->ifsc_code || $acc->account_type)
                <br><span style="color: #666; font-size: 10px;">{{ $acc->account_type ?? '' }}{{ ($acc->account_type && $acc->ifsc_code) ? ' | ' : '' }}{{ $acc->ifsc_code ? 'IFSC: ' . $acc->ifsc_code : '' }}</span>
                @endif
            </td>
            <td>
                <span style="color: #444; font-weight: bold;">{{ number_format($acc->opening_balance ?? 0, 2) }}</span>
            </td>
            <td>
                <span style="color: #065f46; font-weight: bold;">{{ number_format($acc->current_balance ?? 0, 2) }}</span>
            </td>
            <td>
                <span>{{ $acc->status == 1 ? 'Active' : 'Inactive' }}</span>
            </td>
            <td style="text-align: center;">
                <span style="color: #555; font-size: 10px;">{{ $acc->notes ?: '-' }}</span>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="6" style="text-align: center; color: #777; padding: 20px;">No bank accounts found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection