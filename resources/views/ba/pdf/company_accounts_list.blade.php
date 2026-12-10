@extends('pdf.master_layout')

@section('title', 'Company Bank Accounts Report')

@section('content')
<h3 style="color: #334e68; margin-bottom: 15px; text-transform: uppercase; font-size: 14px;">
    Company Bank Accounts &mdash; {{ $company_name ?? 'OMSystem Portal' }}
</h3>

<table class="report-table">
    <thead>
        <tr>
            <th width="5%" style="text-align: center;">#</th>
            <th width="22%">Bank & Branch</th>
            <th width="24%">Account Holder & Number</th>
            <th width="14%">IFSC / Type</th>
            <th width="12%">Opening Bal</th>
            <th width="13%">Current Bal</th>
            <th width="10%" style="text-align: center;">Status</th>
        </tr>
    </thead>
    <tbody>
        @forelse($accounts as $index => $acc)
        @php
        $typeLabel = \App\Models\BaCompanyAccount::ACCOUNT_TYPES[(int) $acc->account_type] ?? '-';
        @endphp
        <tr>
            <td style="text-align: center;">{{ $index + 1 }}</td>
            <td>
                <strong>{{ $acc->bank_name }}</strong>
                @if($acc->is_default)
                <br><span style="color: #0284c7; font-size: 10px; font-weight: bold;">Default</span>
                @endif
                @if($acc->branch_name)
                <br><span style="color: #666; font-size: 10px;">Branch: {{ $acc->branch_name }}</span>
                @endif
            </td>
            <td>
                <strong>{{ $acc->account_holder_name }}</strong>
                <br><span style="color: #555; font-size: 10px;">A/C: {{ $acc->account_number }}</span>
            </td>
            <td>
                <span style="font-size: 10px;">IFSC: {{ $acc->ifsc_code ?: '-' }}</span>
                <br><span style="color: #666; font-size: 10px;">Type: {{ $typeLabel }}</span>
            </td>
            <td>{{ number_format((float) ($acc->opening_balance ?? 0), 2) }}</td>
            <td><strong>{{ number_format((float) ($acc->current_balance ?? 0), 2) }}</strong></td>
            <td style="text-align: center;">
                @if((int) $acc->status === 1)
                <span style="color: #065f46; font-weight: bold;">Active</span>
                @else
                <span style="color: #6b7280; font-weight: bold;">Inactive</span>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="7" style="text-align: center; color: #777; padding: 20px;">No bank accounts found.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@endsection